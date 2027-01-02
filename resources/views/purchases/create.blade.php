<x-layouts.app title="Receive Stock" subtitle="Record a supplier delivery and update inventory atomically">
    <div class="mx-auto max-w-6xl">
        <div class="mb-6">
            <a href="{{ route('purchases.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-600">← Back to purchases</a>
            <h2 class="mt-3 text-xl font-semibold text-slate-900">Receive a purchase</h2>
            <p class="mt-1 text-sm text-slate-500">Saving this receipt increases stock and writes a movement record for every line.</p>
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

        <form method="POST" action="{{ route('purchases.store') }}" class="space-y-6">
            @csrf

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <h3 class="text-sm font-semibold text-slate-900">Receipt details</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="reference_number" class="block text-sm font-medium text-slate-700">Reference number</label>
                        <input id="reference_number" name="reference_number" value="{{ old('reference_number') }}" required maxlength="100" placeholder="e.g. GRN-2027-001" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                    <div>
                        <label for="supplier_id" class="block text-sm font-medium text-slate-700">Supplier (optional)</label>
                        <select id="supplier_id" name="supplier_id" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                            <option value="">No supplier selected</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="branch_id" class="block text-sm font-medium text-slate-700">Receive into branch</label>
                        <select id="branch_id" name="branch_id" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                            <option value="">No branch selected</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) old('branch_id', $defaultBranchId) === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="purchased_at" class="block text-sm font-medium text-slate-700">Received date & time</label>
                        <input id="purchased_at" name="purchased_at" type="datetime-local" value="{{ old('purchased_at', $purchasedAt) }}" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                </div>
                <div class="mt-5">
                    <label for="notes" class="block text-sm font-medium text-slate-700">Notes (optional)</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="65535" placeholder="Delivery condition, invoice details or other notes..." class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">{{ old('notes') }}</textarea>
                </div>
            </section>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 sm:px-7">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Items received</h3>
                        <p class="mt-1 text-xs text-slate-500">Add up to 10 distinct active products per receipt.</p>
                    </div>
                    <span class="text-xs text-slate-500">Unit cost is recorded for the purchase and the latest product cost.</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Product</th>
                                <th class="px-4 py-3 text-right">Quantity</th>
                                <th class="px-4 py-3 text-right">Unit cost</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @for ($i = 0; $i < 10; $i++)
                                <tr>
                                    <td class="min-w-64 px-4 py-3">
                                        <select name="items[{{ $i }}][product_id]" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                                            <option value="">Choose product {{ $i + 1 }}</option>
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id }}" @selected((string) old("items.$i.product_id") === (string) $product->id)>{{ $product->name }} · {{ $product->sku }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="min-w-32 px-4 py-3">
                                        <input name="items[{{ $i }}][quantity]" type="number" min="1" max="4294967295" step="1" value="{{ old("items.$i.quantity") }}" placeholder="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-right text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                                    </td>
                                    <td class="min-w-36 px-4 py-3">
                                        <input name="items[{{ $i }}][unit_cost]" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old("items.$i.unit_cost") }}" placeholder="0.00" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-right text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                                    </td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-100 bg-slate-50 px-5 py-4 text-xs leading-5 text-slate-600 sm:px-7">
                    At least one product line is required. Empty rows are ignored. Duplicate products in one receipt are not allowed; combine their quantities into one line. Stock is only changed after the entire receipt succeeds.
                </div>
            </section>

            <div class="flex flex-wrap justify-end gap-3">
                <a href="{{ route('purchases.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">Receive stock & save purchase</button>
            </div>
        </form>
    </div>
</x-layouts.app>
