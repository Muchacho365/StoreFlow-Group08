<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->businessId($request);
        $products = Product::query()
            ->with('category')
            ->orderBy('name')
            ->paginate(15);

        return view('products.index', compact('products'));
    }

    public function create(Request $request): View
    {
        $this->businessId($request);

        return view('products.form', [
            'product' => null,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeSku($request);

        $validated = $request->validate($this->rules($this->businessId($request)));

        Product::create([
            'category_id' => $validated['category_id'] ?? null,
            'sku' => $validated['sku'],
            'barcode' => $validated['barcode'] ?? null,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'unit' => $validated['unit'],
            'cost_price' => $validated['cost_price'],
            'selling_price' => $validated['selling_price'],
            'reorder_level' => $validated['reorder_level'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(Request $request, int $product): View
    {
        $this->businessId($request);
        $record = Product::query()->findOrFail($product);

        $categories = Category::query()
            ->where(function (Builder $query) use ($record): void {
                $query->where('is_active', true)
                    ->orWhere('id', $record->category_id);
            })
            ->orderBy('name')
            ->get();

        return view('products.form', [
            'product' => $record,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, int $product): RedirectResponse
    {
        $this->normalizeSku($request);

        $record = Product::query()->findOrFail($product);
        $validated = $request->validate($this->rules($this->businessId($request), $record->id, $record->category_id));

        $record->fill([
            'category_id' => $validated['category_id'] ?? null,
            'sku' => $validated['sku'],
            'barcode' => $validated['barcode'] ?? null,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'unit' => $validated['unit'],
            'cost_price' => $validated['cost_price'],
            'selling_price' => $validated['selling_price'],
            'reorder_level' => $validated['reorder_level'],
            'is_active' => $request->boolean('is_active'),
        ]);
        $record->save();

        return redirect()->route('products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Request $request, int $product): RedirectResponse
    {
        $record = Product::query()->findOrFail($product);
        $businessId = $this->businessId($request);

        // These checks intentionally use scoped query-builder reads because the
        // related transaction/ledger models belong to later StoreFlow cards.
        // Never cascade-delete historical stock or transaction records.
        $hasHistory = collect([
            'purchase_items',
            'sale_items',
            'stock_movements',
            'notifications',
        ])->contains(fn (string $table): bool => DB::table($table)
            ->where('business_id', $businessId)
            ->where('product_id', $record->id)
            ->exists());

        if ($hasHistory) {
            return redirect()->route('products.index')
                ->with('warning', 'This product has stock or transaction history and cannot be deleted. Deactivate it instead.');
        }

        $record->delete();

        return redirect()->route('products.index')
            ->with('success', 'Product deleted successfully.');
    }

    private function normalizeSku(Request $request): void
    {
        if (is_string($request->input('sku'))) {
            $request->merge(['sku' => Str::upper(trim($request->input('sku')))]);
        }
    }

    private function businessId(Request $request): int
    {
        $businessId = $request->user()?->business_id;

        abort_unless($businessId, 403);

        return (int) $businessId;
    }

    private function rules(int $businessId, ?int $ignoreProductId = null, ?int $existingCategoryId = null): array
    {
        $uniqueSku = Rule::unique('products', 'sku')
            ->where(fn (QueryBuilder $query) => $query->where('business_id', $businessId));

        if ($ignoreProductId !== null) {
            $uniqueSku->ignore($ignoreProductId);
        }

        return [
            'sku' => ['required', 'string', 'max:100', $uniqueSku],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')
                    ->where(function (QueryBuilder $query) use ($businessId, $existingCategoryId): void {
                        $query->where('business_id', $businessId)
                            ->where(function (QueryBuilder $categoryQuery) use ($existingCategoryId): void {
                                $categoryQuery->where('is_active', true);

                                if ($existingCategoryId !== null) {
                                    $categoryQuery->orWhere('id', $existingCategoryId);
                                }
                            });
                    }),
            ],
            'barcode' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:'.(65535)],
            'unit' => ['required', 'string', 'max:30'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ];
    }
}
