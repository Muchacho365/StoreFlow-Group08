@props([
    'user' => null,
    'businessName' => null,
    'unreadNotificationsCount' => 0,
])

@php
    $currentUser = $user ?? auth()->user();
    $resolvedBusinessName = $businessName ?? $currentUser?->business?->name ?? config('app.name', 'StoreFlow');
    $roleLabel = $currentUser?->role?->label ?? 'No Role';
    $userName = $currentUser?->name ?? 'Guest';
    $initials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'SF';

    $visibleSections = collect(config('navigation.sections', []))
        ->map(function (array $section) use ($currentUser): array {
            $items = collect($section['items'] ?? [])
                ->filter(fn (array $item): bool => $currentUser !== null
                    && isset($item['permission'])
                    && $currentUser->hasPermission($item['permission']))
                ->values()
                ->all();

            return [
                'label' => $section['label'] ?? '',
                'items' => $items,
            ];
        })
        ->filter(fn (array $section): bool => count($section['items']) > 0)
        ->values();
@endphp

<div
    data-sidebar-backdrop
    class="fixed inset-0 z-30 hidden bg-slate-950/60 backdrop-blur-[1px] lg:hidden"
    aria-hidden="true"
></div>

<aside
    id="storeflow-sidebar"
    data-sidebar-panel
    aria-label="Sidebar navigation"
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-slate-900 text-slate-200 transition-transform duration-200 ease-out lg:translate-x-0"
>
    {{-- Brand Header --}}
    <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-slate-800 px-4">
        <div class="flex min-w-0 items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500 text-sm font-bold text-slate-950 shadow-sm">
                SF
            </div>
            <div class="min-w-0">
                <div class="truncate text-sm font-semibold tracking-tight text-white">StoreFlow</div>
                <div class="truncate text-xs text-slate-400" title="{{ $resolvedBusinessName }}">
                    {{ $resolvedBusinessName }}
                </div>
            </div>
        </div>

        <button
            type="button"
            data-sidebar-close
            class="inline-flex rounded-md p-1.5 text-slate-400 transition hover:bg-slate-800 hover:text-white lg:hidden"
            aria-label="Close navigation menu"
        >
            <x-nav-icon name="x" class="h-5 w-5" />
        </button>
    </div>

    {{-- Role-Aware Navigation --}}
    <nav class="sidebar-scroll flex-1 overflow-y-auto px-3 py-4" aria-label="Main modules">
        @if ($visibleSections->isEmpty())
            <div class="rounded-lg border border-slate-800 bg-slate-800/40 px-3 py-4 text-xs text-slate-400">
                No modules available for your role.
            </div>
        @else
            <div class="space-y-6">
                @foreach ($visibleSections as $section)
                    <div>
                        <p class="mb-2 px-2.5 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                            {{ $section['label'] }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($section['items'] as $item)
                                @php
                                    $routeExists = isset($item['route']) && \Illuminate\Support\Facades\Route::has($item['route']);
                                    $isActive = $routeExists && request()->routeIs($item['match'] ?? $item['route']);
                                    $showAlertBadge = ($item['route'] ?? null) === 'notifications.index' && $unreadNotificationsCount > 0;
                                @endphp
                                <li>
                                    @if ($routeExists)
                                        <a
                                            href="{{ route($item['route']) }}"
                                            @if ($isActive) aria-current="page" @endif
                                            class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-sm font-medium transition {{ $isActive ? 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30 ring-inset' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                        >
                                            <span class="flex min-w-0 items-center gap-3">
                                                <x-nav-icon :name="$item['icon'] ?? 'cube'" class="h-5 w-5 shrink-0" />
                                                <span class="truncate">{{ $item['label'] }}</span>
                                            </span>

                                            @if ($showAlertBadge)
                                                <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-amber-500/20 px-1.5 py-0.5 text-[11px] font-semibold text-amber-300">
                                                    {{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}
                                                </span>
                                            @endif
                                        </a>
                                    @else
                                        <span
                                            aria-disabled="true"
                                            title="Module not yet enabled"
                                            class="flex cursor-not-allowed items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-sm font-medium text-slate-500"
                                        >
                                            <span class="flex min-w-0 items-center gap-3">
                                                <x-nav-icon :name="$item['icon'] ?? 'cube'" class="h-5 w-5 shrink-0 opacity-70" />
                                                <span class="truncate">{{ $item['label'] }}</span>
                                            </span>

                                            <span class="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-medium tracking-wide text-slate-400 uppercase">
                                                Soon
                                            </span>
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </nav>

    {{-- User Footer --}}
    <div class="shrink-0 border-t border-slate-800 p-3">
        <div class="flex items-center gap-3 rounded-lg bg-slate-800/60 px-2.5 py-2.5">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-700 text-xs font-semibold text-white">
                {{ $initials }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-medium text-white">{{ $userName }}</div>
                <div class="truncate text-xs text-emerald-400">{{ $roleLabel }}</div>
            </div>
        </div>
    </div>
</aside>
