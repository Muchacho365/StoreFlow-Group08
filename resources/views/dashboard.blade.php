<x-layouts.app title="Dashboard" subtitle="Your business at a glance">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-sm font-medium text-emerald-700">Workspace ready</p>
        <h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">
            Welcome, {{ auth()->user()->name }}.
        </h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
            Your StoreFlow account is signed in and your workspace is protected.
            Your business tools will appear here as their modules are enabled.
        </p>
    </section>
</x-layouts.app>
