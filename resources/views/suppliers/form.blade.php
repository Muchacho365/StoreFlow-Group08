<x-layouts.app
    :title="$supplier ? 'Edit Supplier' : 'Add Supplier'"
    subtitle="Maintain supplier contacts and business details"
>
    <div class="mx-auto max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('suppliers.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-600">← Back to suppliers</a>
            <h2 class="mt-3 text-xl font-semibold text-slate-900">{{ $supplier ? 'Update supplier' : 'Create supplier' }}</h2>
            <p class="mt-1 text-sm text-slate-500">Supplier details are only visible to users in your business.</p>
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

        <form method="POST" action="{{ $supplier ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @if ($supplier)
                @method('PUT')
            @endif

            <div>
                <h3 class="text-sm font-semibold text-slate-900">Supplier information</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="block text-sm font-medium text-slate-700">Supplier name</label>
                        <input id="name" name="name" value="{{ old('name', $supplier?->name) }}" required maxlength="255" autofocus placeholder="e.g. Accra Wholesale Ltd." class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                    <div>
                        <label for="contact_person" class="block text-sm font-medium text-slate-700">Contact person</label>
                        <input id="contact_person" name="contact_person" value="{{ old('contact_person', $supplier?->contact_person) }}" maxlength="255" placeholder="Primary contact name" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $supplier?->email) }}" maxlength="255" autocomplete="email" placeholder="supplier@example.com" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium text-slate-700">Phone number</label>
                        <input id="phone" name="phone" value="{{ old('phone', $supplier?->phone) }}" maxlength="50" autocomplete="tel" placeholder="e.g. 024 000 0000" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                    <div>
                        <label for="address" class="block text-sm font-medium text-slate-700">Address</label>
                        <input id="address" name="address" value="{{ old('address', $supplier?->address) }}" maxlength="255" placeholder="Supplier location or address" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-6">
                <label for="notes" class="block text-sm font-medium text-slate-700">Notes (optional)</label>
                <textarea id="notes" name="notes" rows="4" placeholder="Payment terms, delivery details or other notes..." class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">{{ old('notes', $supplier?->notes) }}</textarea>
            </div>

            <label for="is_active" class="flex items-start gap-3 rounded-lg border border-slate-200 p-4">
                <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $supplier?->is_active ?? true)) class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>
                    <span class="block text-sm font-medium text-slate-800">Active supplier</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Inactive suppliers remain in historical records but can be excluded from future supplier selection.</span>
                </span>
            </label>

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('suppliers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">{{ $supplier ? 'Save changes' : 'Create supplier' }}</button>
            </div>
        </form>
    </div>
</x-layouts.app>
