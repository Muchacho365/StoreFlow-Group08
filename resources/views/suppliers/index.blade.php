<x-layouts.app title="Suppliers" subtitle="Manage your supplier directory and contact details">
    @php
        $canManageSuppliers = auth()->user()?->hasPermission('SUPPLIER_MANAGE') ?? false;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Supplier directory</h2>
            <p class="mt-1 text-sm text-slate-500">Keep supplier contacts and details in one place.</p>
        </div>
        @if ($canManageSuppliers)
            <a href="{{ route('suppliers.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                Add supplier
            </a>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3">Contact person</th>
                        <th class="px-5 py-3">Email / phone</th>
                        <th class="px-5 py-3">Products</th>
                        <th class="px-5 py-3">Status</th>
                        @if ($canManageSuppliers)
                            <th class="px-5 py-3 text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $supplier->name }}</p>
                                @if ($supplier->address)
                                    <p class="mt-0.5 max-w-xs truncate text-xs text-slate-500">{{ $supplier->address }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $supplier->contact_person ?: '—' }}</td>
                            <td class="px-5 py-4">
                                @if ($supplier->email)
                                    <p class="text-slate-700">{{ $supplier->email }}</p>
                                @endif
                                <p class="mt-0.5 text-xs text-slate-500">{{ $supplier->phone ?: '—' }}</p>
                            </td>
                            <td class="px-5 py-4 tabular-nums text-slate-700">{{ number_format($supplier->products_count) }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $supplier->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            @if ($canManageSuppliers)
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('suppliers.edit', $supplier) }}" class="font-medium text-emerald-700 hover:text-emerald-600">Edit</a>
                                        <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" onsubmit="return confirm('Delete this supplier? Suppliers linked to products or purchases cannot be deleted.')">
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
                            <td colspan="{{ $canManageSuppliers ? 6 : 5 }}" class="px-5 py-12 text-center">
                                <p class="font-medium text-slate-900">No suppliers yet</p>
                                <p class="mt-1 text-sm text-slate-500">Add your first supplier to build your business directory.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($suppliers->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $suppliers->links() }}</div>
        @endif
    </div>
</x-layouts.app>
