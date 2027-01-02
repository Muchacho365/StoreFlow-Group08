@props([
    'title' => null,
    'heading' => null,
    'subheading' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title.' — StoreFlow' : 'StoreFlow' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
        <div class="w-full max-w-2xl">
            <div class="mb-6 flex flex-col items-center text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500 text-sm font-bold text-slate-950 shadow-sm">
                        SF
                    </span>
                    <span class="text-xl font-semibold tracking-tight text-slate-900">StoreFlow</span>
                </a>

                @if ($heading)
                    <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900">
                        {{ $heading }}
                    </h1>
                @endif

                @if ($subheading)
                    <p class="mt-1.5 text-sm text-slate-600">
                        {{ $subheading }}
                    </p>
                @endif
            </div>

            <x-flash-messages />

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="mt-6 text-center text-sm text-slate-600">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</body>
</html>
