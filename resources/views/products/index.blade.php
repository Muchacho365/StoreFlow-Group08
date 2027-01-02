<x-layouts.app title="Products" subtitle="Manage the products in your business catalogue">
    @php
        $canManageProducts = auth()->user()?->hasPermission('PRODUCT_MANAGE') ?? false;
        $currency = auth()->user()?->business?->currency ?? 'GHS';
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Products</h2>
            <p class="mt-1 text-sm text-slate-500">Maintain product details, pricing, SKUs and reorder levels.</p>
        </div>
        @if ($canManageProducts)
            <a href="{{ route('products.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                Add product
            </a>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">SKU</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3 text-right">Cost</th>
                        <th class="px-5 py-3 text-right">Selling price</th>
                        <th class="px-5 py-3 text-right">On hand</th>
                        <th class="px-5 py-3 text-right">Reorder level</th>
                        <th class="px-5 py-3">Status</th>
                        @if ($canManageProducts)
                            <th class="px-5 py-3 text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $product->name }}</p>
                                @if ($product->barcode)
                                    <p class="mt-0.5 text-xs text-slate-500">Barcode: {{ $product->barcode }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-600">{{ $product->sku }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $product->category?->name ?? 'Uncategorised' }}</td>
                            <td class="px-5 py-4 text-right tabular-nums text-slate-600">{{ $currency }} {{ number_format((float) $product->cost_price, 2) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums font-medium text-slate-900">{{ $currency }} {{ number_format((float) $product->selling_price, 2) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums text-slate-700">{{ number_format($product->quantity) }} {{ $product->unit }}</td>
                            <td class="px-5 py-4 text-right tabular-nums text-slate-700">{{ number_format($product->reorder_level) }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $product->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            @if ($canManageProducts)
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('products.edit', $product) }}" class="font-medium text-emerald-700 hover:text-emerald-600">Edit</a>
                                        <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this product? Products with stock or transaction history cannot be deleted.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-medium text-rose-600 hover:text-rose-500">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageProducts ? 9 : 8 }}" class="px-5 py-12 text-center">
                                <p class="font-medium text-slate-900">No products yet</p>
                                <p class="mt-1 text-sm text-slate-500">Add your first product to start building your catalogue.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $products->links() }}</div>
        @endif
    </div>
</x-layouts.app>
