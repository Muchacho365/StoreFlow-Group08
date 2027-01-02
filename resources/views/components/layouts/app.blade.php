@props([
    'title' => null,
    'subtitle' => null,
    'user' => null,
    'unreadNotificationsCount' => 0,
])

@php
    $currentUser = $user ?? auth()->user();
    $businessName = $currentUser?->business?->name ?? config('app.name', 'StoreFlow');
    $businessCurrency = $currentUser?->business?->currency ?? 'GHS';
    $userName = $currentUser?->name ?? 'Guest';
    $userEmail = $currentUser?->email;
    $roleLabel = $currentUser?->role?->label ?? 'No Role';
    $initials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'SF';
    $canViewNotifications = $currentUser?->hasPermission('NOTIFICATION_VIEW') ?? false;
    $hasNotificationsRoute = \Illuminate\Support\Facades\Route::has('notifications.index');
    $hasLogoutRoute = \Illuminate\Support\Facades\Route::has('logout');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title.' — StoreFlow' : 'StoreFlow' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-900 antialiased">
    <div class="min-h-full lg:pl-64">
        <x-sidebar
            :user="$currentUser"
            :business-name="$businessName"
            :unread-notifications-count="$unreadNotificationsCount"
        />

        {{-- Top Bar --}}
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button
                    type="button"
                    data-sidebar-toggle
                    aria-controls="storeflow-sidebar"
                    aria-expanded="false"
                    aria-label="Open navigation menu"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 lg:hidden"
                >
                    <x-nav-icon name="menu" class="h-5 w-5" />
                </button>

                <div class="min-w-0">
                    @isset($header)
                        {{ $header }}
                    @else
                        <h1 class="truncate text-base font-semibold tracking-tight text-slate-900 sm:text-lg">
                            {{ $title ?? 'StoreFlow' }}
                        </h1>
                        @if ($subtitle)
                            <p class="hidden truncate text-xs text-slate-500 sm:block">{{ $subtitle }}</p>
                        @endif
                    @endisset
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                {{-- Tenant / Currency Pill --}}
                <div class="hidden items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700 md:inline-flex">
                    <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                    <span class="max-w-44 truncate">{{ $businessName }}</span>
                    <span class="rounded bg-slate-200/80 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                        {{ $businessCurrency }}
                    </span>
                </div>

                {{-- Low-Stock Alert Bell --}}
                @if ($canViewNotifications)
                    @if ($hasNotificationsRoute)
                        <a
                            href="{{ route('notifications.index') }}"
                            class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                            aria-label="Notifications"
                        >
                            <x-nav-icon name="bell" class="h-5 w-5" />
                            @if ($unreadNotificationsCount > 0)
                                <span class="absolute -top-1 -right-1 inline-flex min-w-4 items-center justify-center rounded-full bg-amber-500 px-1 text-[10px] font-bold text-white">
                                    {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
                                </span>
                            @endif
                        </a>
                    @else
                        <span
                            class="relative inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border border-slate-200 text-slate-400"
                            title="Alerts module not yet enabled"
                            aria-label="Notifications unavailable"
                        >
                            <x-nav-icon name="bell" class="h-5 w-5" />
                        </span>
                    @endif
                @endif

                {{-- User Menu --}}
                <div class="relative">
                    <button
                        type="button"
                        data-user-menu-toggle
                        aria-haspopup="menu"
                        aria-expanded="false"
                        class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white py-1 pr-2 pl-1.5 text-left transition hover:bg-slate-50"
                    >
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-900 text-[11px] font-semibold text-white">
                            {{ $initials }}
                        </span>
                        <span class="hidden min-w-0 sm:block">
                            <span class="block max-w-28 truncate text-xs font-semibold text-slate-900">{{ $userName }}</span>
                            <span class="block truncate text-[10px] text-slate-500">{{ $roleLabel }}</span>
                        </span>
                        <x-nav-icon name="chevron-down" class="h-4 w-4 text-slate-400" />
                    </button>

                    <div
                        data-user-menu
                        role="menu"
                        class="absolute right-0 mt-2 hidden w-56 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg shadow-slate-900/5"
                    >
                        <div class="border-b border-slate-100 px-3 py-2">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $userName }}</p>
                            @if ($userEmail)
                                <p class="truncate text-xs text-slate-500">{{ $userEmail }}</p>
                            @endif
                            <span class="mt-1.5 inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 ring-1 ring-emerald-600/20 ring-inset">
                                {{ $roleLabel }}
                            </span>
                        </div>

                        @if ($hasLogoutRoute)
                            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                                @csrf
                                <button
                                    type="submit"
                                    role="menuitem"
                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50"
                                >
                                    <x-nav-icon name="logout" class="h-4 w-4" />
                                    Sign out
                                </button>
                            </form>
                        @else
                            <div class="mt-1 px-3 py-2 text-xs text-slate-400">
                                Sign-out route pending auth setup.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <x-flash-messages />

            @isset($actions)
                <div class="mb-6 flex flex-wrap items-center justify-end gap-2">
                    {{ $actions }}
                </div>
            @endisset

            {{ $slot }}
        </main>
    </div>
</body>
</html>
