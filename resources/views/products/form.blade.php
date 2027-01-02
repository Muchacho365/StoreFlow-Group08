<x-layouts.app
    :title="$product ? 'Edit Product' : 'Add Product'"
    subtitle="Set up product details, pricing and reorder levels"
>
    <div class="mx-auto max-w-4xl">
        <div class="mb-6">
            <a href="{{ route('products.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-600">← Back to products</a>
            <h2 class="mt-3 text-xl font-semibold text-slate-900">{{ $product ? 'Update product' : 'Create product' }}</h2>
            <p class="mt-1 text-sm text-slate-500">SKU values are unique within your business. Stock quantity is managed separately.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $product ? route('products.update', $product) : route('products.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @if ($product)
                @method('PUT')
            @endif

            <div>
                <h3 class="text-sm font-semibold text-slate-900">Basic information</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700">Product name</label>
                        <input id="name" name="name" value="{{ old('name', $product?->name) }}" required maxlength="255" autofocus placeholder="e.g. Premium Rice 5kg" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                    <div>
                        <label for="sku" class="block text-sm font-medium text-slate-700">SKU</label>
                        <input id="sku" name="sku" value="{{ old('sku', $product?->sku) }}" required maxlength="100" placeholder="e.g. RICE-5KG" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm uppercase focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                        <p class="mt-1 text-xs text-slate-500">Letters are stored in uppercase.</p>
                    </div>
                    <div>
                        <label for="barcode" class="block text-sm font-medium text-slate-700">Barcode (optional)</label>
                        <input id="barcode" name="barcode" value="{{ old('barcode', $product?->barcode) }}" maxlength="100" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                    <div>
                        <label for="category_id" class="block text-sm font-medium text-slate-700">Category (optional)</label>
                        <select id="category_id" name="category_id" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                            <option value="">Uncategorised</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (Inactive)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="unit" class="block text-sm font-medium text-slate-700">Unit</label>
                        <input id="unit" name="unit" value="{{ old('unit', $product?->unit ?? 'pcs') }}" required maxlength="30" placeholder="pcs, kg, litre..." class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-6">
                <h3 class="text-sm font-semibold text-slate-900">Pricing</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="cost_price" class="block text-sm font-medium text-slate-700">Cost price</label>
                        <input id="cost_price" name="cost_price" type="number" inputmode="decimal" min="0" max="9999999999.99" step="0.01" value="{{ old('cost_price', $product?->cost_price ?? '0.00') }}" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                    <div>
                        <label for="selling_price" class="block text-sm font-medium text-slate-700">Selling price</label>
                        <input id="selling_price" name="selling_price" type="number" inputmode="decimal" min="0" max="9999999999.99" step="0.01" value="{{ old('selling_price', $product?->selling_price ?? '0.00') }}" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-6">
                <h3 class="text-sm font-semibold text-slate-900">Stock settings</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="reorder_level" class="block text-sm font-medium text-slate-700">Reorder level</label>
                        <input id="reorder_level" name="reorder_level" type="number" min="0" max="4294967295" step="1" value="{{ old('reorder_level', $product?->reorder_level ?? 0) }}" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                        <p class="mt-1 text-xs text-slate-500">The quantity at which this product should be reordered.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Current quantity</label>
                        <div class="mt-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700">
                            {{ number_format($product?->quantity ?? 0) }} {{ $product?->unit ?? old('unit', 'pcs') }}
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Read-only here. Use stock receiving or adjustment workflows to change stock.</p>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-6">
                <label for="description" class="block text-sm font-medium text-slate-700">Description (optional)</label>
                <textarea id="description" name="description" rows="4" placeholder="Product details..." class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">{{ old('description', $product?->description) }}</textarea>
            </div>

            <label for="is_active" class="flex items-start gap-3 rounded-lg border border-slate-200 p-4">
                <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $product?->is_active ?? true)) class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>
                    <span class="block text-sm font-medium text-slate-800">Active product</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Inactive products remain in records but can be excluded from future sales and purchasing screens.</span>
                </span>
            </label>

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('products.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">{{ $product ? 'Save changes' : 'Create product' }}</button>
            </div>
        </form>
    </div>
</x-layouts.app>
