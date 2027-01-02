<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    private const MAX_MONEY_CENTS = 999999999999;

    private const MAX_STOCK_QUANTITY = 4294967295;

    private const MAX_MOVEMENT_QUANTITY = 2147483647;

    public function index(Request $request): View
    {
        $this->businessId($request);

        $purchases = Purchase::query()
            ->with(['supplier', 'branch', 'user'])
            ->withCount('items')
            ->latest('purchased_at')
            ->latest('id')
            ->paginate(15);

        return view('purchases.index', compact('purchases'));
    }

    public function create(Request $request): View
    {
        $this->businessId($request);

        return view('purchases.create', [
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'defaultBranchId' => $request->user()->branch_id,
            'purchasedAt' => now()->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $businessId = $this->businessId($request);

        if (is_string($request->input('reference_number'))) {
            $request->merge(['reference_number' => Str::upper(trim($request->input('reference_number')))]);
        }

        $this->removeEmptyLines($request);

        $validated = $request->validate([
            'reference_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('purchases', 'reference_number')
                    ->where(fn (QueryBuilder $query) => $query->where('business_id', $businessId)),
            ],
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')
                    ->where(fn (QueryBuilder $query) => $query
                        ->where('business_id', $businessId)
                        ->where('is_active', true)),
            ],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')
                    ->where(fn (QueryBuilder $query) => $query
                        ->where('business_id', $businessId)
                        ->where('is_active', true)),
            ],
            'purchased_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:65535'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')
                    ->where(fn (QueryBuilder $query) => $query
                        ->where('business_id', $businessId)
                        ->where('is_active', true)),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_MOVEMENT_QUANTITY],
            'items.*.unit_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ]);

        $lines = [];
        $subtotalCents = 0;

        foreach ($validated['items'] as $index => $item) {
            $quantity = (int) $item['quantity'];
            $unitCostCents = $this->moneyToCents($item['unit_cost']);

            if ($unitCostCents > 0 && $quantity > intdiv(self::MAX_MONEY_CENTS, $unitCostCents)) {
                throw ValidationException::withMessages([
                    "items.$index.unit_cost" => 'This line total exceeds the maximum supported purchase value.',
                ]);
            }

            $lineTotalCents = $quantity * $unitCostCents;

            if ($lineTotalCents > self::MAX_MONEY_CENTS - $subtotalCents) {
                throw ValidationException::withMessages([
                    'items' => 'The purchase total exceeds the maximum supported value.',
                ]);
            }

            $subtotalCents += $lineTotalCents;
            $lines[] = [
                'product_id' => (int) $item['product_id'],
                'quantity' => $quantity,
                'unit_cost_cents' => $unitCostCents,
                'line_total_cents' => $lineTotalCents,
            ];
        }

        $purchase = DB::transaction(function () use ($request, $validated, $lines, $subtotalCents): Purchase {
            $productIds = collect($lines)->pluck('product_id')->all();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected products are no longer available in this business.',
                ]);
            }

            $purchase = Purchase::create([
                'branch_id' => $validated['branch_id'] ?? null,
                'supplier_id' => $validated['supplier_id'] ?? null,
                'user_id' => $request->user()->id,
                'reference_number' => trim($validated['reference_number']),
                'status' => 'received',
                'subtotal' => $this->centsToMoney($subtotalCents),
                'tax_amount' => '0.00',
                'discount_amount' => '0.00',
                'total_amount' => $this->centsToMoney($subtotalCents),
                'purchased_at' => Carbon::parse($validated['purchased_at']),
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $products->get($line['product_id']);
                $before = (int) $product->quantity;
                $quantity = $line['quantity'];

                if ($quantity > self::MAX_STOCK_QUANTITY - $before) {
                    throw ValidationException::withMessages([
                        'items' => "Receiving {$product->name} would exceed the maximum supported stock quantity.",
                    ]);
                }

                $after = $before + $quantity;
                $unitCost = $this->centsToMoney($line['unit_cost_cents']);

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'line_total' => $this->centsToMoney($line['line_total_cents']),
                ]);

                $product->quantity = $after;
                $product->cost_price = $unitCost;
                $product->save();

                StockMovement::create([
                    'branch_id' => $validated['branch_id'] ?? null,
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'movement_type' => 'purchase',
                    'quantity_change' => $quantity,
                    'quantity_before' => $before,
                    'quantity_after' => $after,
                    'unit_cost' => $unitCost,
                    'reference_type' => 'purchase',
                    'reference_id' => $purchase->id,
                    'notes' => 'Stock received for purchase '.$purchase->reference_number,
                ]);
            }

            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'Purchase received and stock updated successfully.');
    }

    public function show(Request $request, int $purchase): View
    {
        $this->businessId($request);

        $record = Purchase::query()
            ->with(['supplier', 'branch', 'user', 'items.product'])
            ->findOrFail($purchase);

        $movements = StockMovement::query()
            ->with(['product', 'user', 'branch'])
            ->where('reference_type', 'purchase')
            ->where('reference_id', $record->id)
            ->orderBy('id')
            ->get();

        return view('purchases.show', [
            'purchase' => $record,
            'movements' => $movements,
        ]);
    }

    private function businessId(Request $request): int
    {
        $businessId = $request->user()?->business_id;

        abort_unless($businessId, 403);

        return (int) $businessId;
    }

    private function removeEmptyLines(Request $request): void
    {
        $items = $request->input('items');

        if (! is_array($items)) {
            return;
        }

        $items = array_filter(
            $items,
            fn (mixed $item): bool => is_array($item) && filled($item['product_id'] ?? null)
        );

        $request->merge(['items' => array_values($items)]);
    }

    private function moneyToCents(string|int|float $amount): int
    {
        $parts = explode('.', (string) $amount, 2);
        $whole = (int) $parts[0];
        $fraction = str_pad($parts[1] ?? '', 2, '0');

        return ($whole * 100) + (int) substr($fraction, 0, 2);
    }

    private function centsToMoney(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
