<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $this->businessId($request);

        $suppliers = Supplier::query()
            ->withCount('products')
            ->orderBy('name')
            ->paginate(15);

        return view('suppliers.index', compact('suppliers'));
    }

    public function create(Request $request): View
    {
        $this->businessId($request);

        return view('suppliers.form', ['supplier' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        Supplier::create([
            'name' => $validated['name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier created successfully.');
    }

    public function edit(Request $request, int $supplier): View
    {
        $this->businessId($request);

        return view('suppliers.form', [
            'supplier' => Supplier::query()->findOrFail($supplier),
        ]);
    }

    public function update(Request $request, int $supplier): RedirectResponse
    {
        $record = Supplier::query()->findOrFail($supplier);
        $validated = $request->validate($this->rules());

        $record->fill([
            'name' => $validated['name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);
        $record->save();

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Request $request, int $supplier): RedirectResponse
    {
        $record = Supplier::query()->findOrFail($supplier);
        $businessId = $this->businessId($request);

        $isLinkedToProduct = Product::query()
            ->where('business_id', $businessId)
            ->where('supplier_id', $record->id)
            ->exists();

        // Purchase model belongs to a later card, so query its existing table
        // directly while explicitly constraining it to the active tenant.
        $isLinkedToPurchase = DB::table('purchases')
            ->where('business_id', $businessId)
            ->where('supplier_id', $record->id)
            ->exists();

        $isReferenced = $isLinkedToProduct || $isLinkedToPurchase;

        if ($isReferenced) {
            return redirect()->route('suppliers.index')
                ->with('warning', 'This supplier is linked to products or purchase records. Deactivate it instead to preserve history.');
        }

        $record->delete();

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier deleted successfully.');
    }

    private function businessId(Request $request): int
    {
        $businessId = $request->user()?->business_id;

        abort_unless($businessId, 403);

        return (int) $businessId;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:65535'],
        ];
    }
}
