<x-layouts.app title="Categories" subtitle="Organise your products into clear groups">
    @php
        $canManageCategories = auth()->user()?->hasPermission('CATEGORY_MANAGE') ?? false;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Product categories</h2>
            <p class="mt-1 text-sm text-slate-500">Keep your catalogue organised by product type.</p>
        </div>
        @if ($canManageCategories)
            <a href="{{ route('categories.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                Add category
            </a>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Slug</th>
                        <th class="px-5 py-3">Description</th>
                        <th class="px-5 py-3">Status</th>
                        @if ($canManageCategories)
                            <th class="px-5 py-3 text-right">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="px-5 py-4 font-medium text-slate-900">{{ $category->name }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $category->slug }}</td>
                            <td class="max-w-md px-5 py-4 text-slate-600">{{ $category->description ?: '—' }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $category->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $category->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            @if ($canManageCategories)
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('categories.edit', $category) }}" class="font-medium text-emerald-700 hover:text-emerald-600">Edit</a>
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Delete this category? Products assigned to it will become uncategorised.')">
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
                            <td colspan="{{ $canManageCategories ? 5 : 4 }}" class="px-5 py-12 text-center">
                                <p class="font-medium text-slate-900">No categories yet</p>
                                <p class="mt-1 text-sm text-slate-500">Create a category to start organising your products.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $categories->links() }}</div>
        @endif
    </div>
</x-layouts.app>
