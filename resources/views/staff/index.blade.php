<x-layouts.app title="Staff & Roles" subtitle="Manage your business team and access levels">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Staff accounts</h2>
            <p class="mt-1 text-sm text-slate-500">Manage team members, roles and account access.</p>
        </div>
        <a href="{{ route('users.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
            Add staff member
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Staff member</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Branch</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($staff as $member)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $member->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $member->email }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-700">{{ $member->role?->label ?? 'Unassigned' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $member->branch?->name ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $member->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $member->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('users.edit', $member) }}" class="font-medium text-emerald-700 hover:text-emerald-600">Edit</a>
                                    <form method="POST" action="{{ route('users.status', $member) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="font-medium {{ $member->is_active ? 'text-rose-600 hover:text-rose-500' : 'text-slate-600 hover:text-slate-800' }}">
                                            {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center">
                                <p class="font-medium text-slate-900">No staff accounts yet</p>
                                <p class="mt-1 text-sm text-slate-500">Add your first team member to give them access to StoreFlow.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($staff->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $staff->links() }}</div>
        @endif
    </div>
</x-layouts.app>
