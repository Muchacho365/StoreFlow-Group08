<x-layouts.app title="Purchase Receipt" subtitle="Review received items and their stock movement records">
    @php
        $currency = auth()->user()?->business?->currency ?? 'GHS';
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('purchases.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-600">← Back to purchases</a>
            <h2 class="mt-3 text-xl font-semibold text-slate-900">{{ $purchase->reference_number }}</h2>
            <p class="mt-1 text-sm text-slate-500">Received {{ $purchase->purchased_at?->format('d M Y, H:i') }} by {{ $purchase->user?->name ?? 'Unknown' }}</p>
        </div>
        <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-medium text-emerald-700">{{ ucfirst($purchase->status) }}</span>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Supplier</p>
            <p class="mt-1 font-semibold text-slate-900">{{ $purchase->supplier?->name ?? '—' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Branch</p>
            <p class="mt-1 font-semibold text-slate-900">{{ $purchase->branch?->name ?? '—' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Items received</p>
            <p class="mt-1 font-semibold text-slate-900">{{ number_format($purchase->items->count()) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Purchase total</p>
            <p class="mt-1 font-semibold text-slate-900">{{ $currency }} {{ number_format((float) $purchase->total_amount, 2) }}</p>
        </div>
    </div>

    <section class="mb-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">Received purchase items</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">SKU</th>
                        <th class="px-5 py-3 text-right">Quantity</th>
                        <th class="px-5 py-3 text-right">Unit cost</th>
                        <th class="px-5 py-3 text-right">Line total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($purchase->items as $item)
                        <tr>
                            <td class="px-5 py-4 font-medium text-slate-900">{{ $item->product?->name ?? 'Deleted product' }}</td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-600">{{ $item->product?->sku ?? '—' }}</td>
                            <td class="px-5 py-4 text-right tabular-nums text-slate-700">{{ number_format($item->quantity) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums text-slate-700">{{ $currency }} {{ number_format((float) $item->unit_cost, 2) }}</td>
                            <td class="px-5 py-4 text-right font-medium tabular-nums text-slate-900">{{ $currency }} {{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-slate-200 bg-slate-50">
                    <tr>
                        <th colspan="4" class="px-5 py-3 text-right text-sm font-semibold text-slate-700">Total</th>
                        <th class="px-5 py-3 text-right text-sm font-semibold text-slate-900">{{ $currency }} {{ number_format((float) $purchase->total_amount, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
        @if ($purchase->notes)
            <div class="border-t border-slate-100 px-5 py-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Notes</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $purchase->notes }}</p>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">Stock movement log</h3>
            <p class="mt-1 text-xs text-slate-500">Every line below records the before and after stock quantity.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3 text-right">Change</th>
                        <th class="px-5 py-3 text-right">Before</th>
                        <th class="px-5 py-3 text-right">After</th>
                        <th class="px-5 py-3">Recorded by</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="px-5 py-4 font-medium text-slate-900">{{ $movement->product?->name ?? 'Deleted product' }}</td>
                            <td class="px-5 py-4 text-right font-semibold tabular-nums text-emerald-700">+{{ number_format($movement->quantity_change) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums text-slate-600">{{ number_format($movement->quantity_before) }}</td>
                            <td class="px-5 py-4 text-right tabular-nums font-semibold text-slate-900">{{ number_format($movement->quantity_after) }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $movement->user?->name ?? 'Unknown' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">No stock movements were recorded for this receipt.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
