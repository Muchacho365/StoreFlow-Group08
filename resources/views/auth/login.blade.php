<x-layouts.guest
    title="Sign In"
    heading="Welcome back"
    subheading="Sign in to continue to your StoreFlow workspace."
>
    @if ($errors->any())
        <div
            role="alert"
            class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900"
        >
            <p class="font-medium">We couldn't sign you in.</p>
            <ul class="mt-1.5 list-disc space-y-0.5 pl-5 text-rose-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">
                Email address
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                placeholder="you@store.com"
                class="mt-1.5 block w-full rounded-lg border px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition placeholder:text-slate-400 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none {{ $errors->has('email') ? 'border-rose-400 focus:border-rose-500' : 'border-slate-300 focus:border-emerald-500' }}"
            >
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">
                Password
            </label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 focus:outline-none"
            >
        </div>

        <label for="remember" class="flex items-center gap-2 text-sm text-slate-600">
            <input
                id="remember"
                name="remember"
                type="checkbox"
                value="1"
                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
            >
            Remember me
        </label>

        <button
            type="submit"
            class="flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-500 focus:ring-2 focus:ring-emerald-500/40 focus:ring-offset-2 focus:outline-none"
        >
            Sign in
        </button>
    </form>

    <x-slot:footer>
        Don't have a business account?
        <a href="{{ route('register') }}" class="font-semibold text-emerald-700 hover:text-emerald-600">
            Create one
        </a>
    </x-slot:footer>
</x-layouts.guest>
