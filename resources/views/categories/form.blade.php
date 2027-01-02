<x-layouts.app
    :title="$category ? 'Edit Category' : 'Add Category'"
    subtitle="Keep your product catalogue organised"
>
    <div class="mx-auto max-w-2xl">
        <div class="mb-6">
            <a href="{{ route('categories.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-600">← Back to categories</a>
            <h2 class="mt-3 text-xl font-semibold text-slate-900">{{ $category ? 'Update category' : 'Create category' }}</h2>
            <p class="mt-1 text-sm text-slate-500">Category names must be unique within your business.</p>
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

        <form method="POST" action="{{ $category ? route('categories.update', $category) : route('categories.store') }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @if ($category)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700">Category name</label>
                <input id="name" name="name" value="{{ old('name', $category?->name) }}" required maxlength="255" autofocus placeholder="e.g. Beverages" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700">Description (optional)</label>
                <textarea id="description" name="description" rows="4" maxlength="2000" placeholder="A short description of this category" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">{{ old('description', $category?->description) }}</textarea>
            </div>

            <label for="is_active" class="flex items-start gap-3 rounded-lg border border-slate-200 p-4">
                <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $category?->is_active ?? true)) class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>
                    <span class="block text-sm font-medium text-slate-800">Active category</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Inactive categories remain saved but are not available for new product assignments.</span>
                </span>
            </label>

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('categories.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">{{ $category ? 'Save changes' : 'Create category' }}</button>
            </div>
        </form>
    </div>
</x-layouts.app>
