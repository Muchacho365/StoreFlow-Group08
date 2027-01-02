@php
    $alerts = [
        [
            'message' => session('success') ?? session('status'),
            'classes' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'button' => 'text-emerald-700 hover:bg-emerald-100',
            'role' => 'status',
        ],
        [
            'message' => session('warning'),
            'classes' => 'border-amber-200 bg-amber-50 text-amber-900',
            'button' => 'text-amber-700 hover:bg-amber-100',
            'role' => 'status',
        ],
        [
            'message' => session('error'),
            'classes' => 'border-rose-200 bg-rose-50 text-rose-900',
            'button' => 'text-rose-700 hover:bg-rose-100',
            'role' => 'alert',
        ],
    ];
@endphp

@foreach ($alerts as $alert)
    @if (filled($alert['message']))
        <div
            data-flash-alert
            role="{{ $alert['role'] }}"
            class="mb-4 flex items-start justify-between gap-3 rounded-lg border px-4 py-3 text-sm {{ $alert['classes'] }}"
        >
            <p class="leading-relaxed">{{ $alert['message'] }}</p>
            <button
                type="button"
                data-flash-dismiss
                class="rounded-md p-1 transition {{ $alert['button'] }}"
                aria-label="Dismiss message"
            >
                <x-nav-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    @endif
@endforeach
