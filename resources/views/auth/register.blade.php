<x-layouts.guest
    title="Register Business"
    heading="Create your StoreFlow business"
    subheading="Set up your store workspace and owner account. A Main Branch is created automatically."
>
    @if ($errors->any())
        <div
            role="alert"
            class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900"
        >
            <p class="font-medium">Please review the highlighted fields below.</p>
            <ul class="mt-1.5 list-disc space-y-0.5 pl-5 text-rose-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="space-y-8" novalidate>
        @csrf

        {{-- Business Details --}}
        <fieldset class="space-y-4">
            <legend class="border-b border-slate-200 pb-2 text-sm font-semibold text-slate-900">
                Business details
            </legend>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="business_name" class="block text-sm font-medium text-slate-700">
                        Business name <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="business_name"
                        name="business_name"
                        type="text"
                        value="{{ old('business_name') }}"
                        required
                        autofocus
                        autocomplete="organization"
                        placeholder="e.g. Takoradi Mart Ltd"
                        class="mt-1.5 block w-full rounded-lg border px-3.5 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('business_name') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
                    >
                    @error('business_name')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="business_email" class="block text-sm font-medium text-slate-700">
                        Business email
                        <span class="font-normal text-slate-400">(optional)</span>
                    </label>
                    <input
                        id="business_email"
                        name="business_email"
                        type="email"
                        value="{{ old('business_email') }}"
                        autocomplete="email"
                        placeholder="Defaults to owner email"
                        class="mt-1.5 block w-full rounded-lg border px-3.5 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('business_email') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
                    >
                    @error('business_email')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="business_phone" class="block text-sm font-medium text-slate-700">
                        Business phone
                        <span class="font-normal text-slate-400">(optional)</span>
                    </label>
                    <input
                        id="business_phone"
                        name="business_phone"
                        type="tel"
                        value="{{ old('business_phone') }}"
                        autocomplete="tel"
                        placeholder="e.g. +233 24 000 0000"
                        class="mt-1.5 block w-full rounded-lg border px-3.5 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('business_phone') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
                    >
                    @error('business_phone')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="business_address" class="block text-sm font-medium text-slate-700">
                        Store address
                        <span class="font-normal text-slate-400">(optional)</span>
                    </label>
                    <input
                        id="business_address"
                        name="business_address"
                        type="text"
                        value="{{ old('business_address') }}"
                        autocomplete="street-address"
                        placeholder="Street, city, region"
                        class="mt-1.5 block w-full rounded-lg border px-3.5 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('business_address') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
                    >
                    @error('business_address')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="currency" class="block text-sm font-medium text-slate-700">
                        Default currency
                    </label>
                    <select
                        id="currency"
                        name="currency"
                        class="mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2 text-sm text-slate-900 shadow-xs transition focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('currency') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
                    >
                        @foreach ($currencies as $currencyCode)
                            <option value="{{ $currencyCode }}" @selected(old('currency', 'GHS') === $currencyCode)>
                                {{ $currencyCode }}
                            </option>
                        @endforeach
                    </select>
                    @error('currency')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </fieldset>

        {{-- Owner Account --}}
        <fieldset class="space-y-4">
            <legend class="border-b border-slate-200 pb-2 text-sm font-semibold text-slate-900">
                Owner account
            </legend>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-medium text-slate-700">
                        Full name <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        autocomplete="name"
                        placeholder="e.g. Ama Mensah"
                        class="mt-1.5 block w-full rounded-lg border px-3.5 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('name') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
                    >
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">
                        Owner email <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        placeholder="you@store.com"
                        class="mt-1.5 block w-full rounded-lg border px-3.5 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('email') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
                    >
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700">
                        Phone number
                        <span class="font-normal text-slate-400">(optional)</span>
                    </label>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone') }}"
                        autocomplete="tel"
                        placeholder="e.g. +233 55 000 0000"
                        class="mt-1.5 block w-full rounded-lg border px-3.5 py-2 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('phone') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
                    >
                    @error('phone')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">
                        Password <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="mt-1.5 block w-full rounded-lg border px-3.5 py-2 text-sm text-slate-900 shadow-xs transition focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
                    >
                    @error('password')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700">
                        Confirm password <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 shadow-xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
                    >
                </div>
            </div>
        </fieldset>

        <div class="pt-1">
            <button
                type="submit"
                class="flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-500 focus:ring-2 focus:ring-emerald-500/40 focus:ring-offset-2 focus:outline-none"
            >
                Create Business Account
            </button>
        </div>
    </form>

    @if (\Illuminate\Support\Facades\Route::has('login'))
        <x-slot:footer>
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:text-emerald-600">
                Sign in
            </a>
        </x-slot:footer>
    @endif
</x-layouts.guest>
