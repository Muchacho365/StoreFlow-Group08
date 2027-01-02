<x-layouts.app title="Purchases" subtitle="Review received stock purchases and their transaction records">
    @php
        $canReceivePurchases = auth()->user()?->hasPermission('PURCHASE_CREATE') ?? false;
        $currency = auth()->user()?->business?->currency ?? 'GHS';
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Purchase receipts</h2>
            <p class="mt-1 text-sm text-slate-500">Every receipt updates stock and records its movement history.</p>
        </div>
        @if ($canReceivePurchases)
            <a href="{{ route('purchases.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                Receive stock
            </a>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3">Branch</th>
                        <th class="px-5 py-3">Received</th>
                        <th class="px-5 py-3 text-right">Items</th>
                        <th class="px-5 py-3 text-right">Total</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="px-5 py-4">
                                <a href="{{ route('purchases.show', $purchase) }}" class="font-semibold text-emerald-700 hover:text-emerald-600">
                                    {{ $purchase->reference_number }}
                                </a>
                                <p class="mt-0.5 text-xs text-slate-500">By {{ $purchase->user?->name ?? 'Unknown' }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-700">{{ $purchase->supplier?->name ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $purchase->branch?->name ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $purchase->purchased_at?->format('d M Y, H:i') ?? '—' }}</td>
                            <td class="px-5 py-4 text-right tabular-nums text-slate-700">{{ number_format($purchase->items_count) }}</td>
                            <td class="px-5 py-4 text-right font-medium tabular-nums text-slate-900">{{ $currency }} {{ number_format((float) $purchase->total_amount, 2) }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                    {{ ucfirst($purchase->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <p class="font-medium text-slate-900">No purchase receipts yet</p>
                                <p class="mt-1 text-sm text-slate-500">Received purchases will appear here with their stock movement history.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchases->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $purchases->links() }}</div>
        @endif
    </div>
</x-layouts.app>
