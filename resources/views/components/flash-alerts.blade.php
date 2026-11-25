@php
    $flashMessages = collect(['success', 'error', 'warning', 'status'])
        ->map(fn (string $type): array => ['type' => $type, 'message' => session($type)])
        ->filter(fn (array $flash): bool => is_string($flash['message']) && $flash['message'] !== '')
        ->values();
@endphp

@if ($flashMessages->isNotEmpty())
    <div class="mx-auto mb-5 w-full max-w-7xl space-y-3 px-4 sm:px-6 lg:px-10" data-swal-flash-group>
        @foreach ($flashMessages as $flash)
            @php
                $classes = match ($flash['type']) {
                    'success', 'status' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                    'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
                    default => 'border-rose-200 bg-rose-50 text-rose-800',
                };
                $role = in_array($flash['type'], ['success', 'status'], true) ? 'status' : 'alert';
            @endphp

            <div class="rounded-2xl border px-5 py-4 text-sm font-medium {{ $classes }}" role="{{ $role }}" data-swal-flash="{{ $flash['type'] }}">
                {{ $flash['message'] }}
            </div>
        @endforeach
    </div>
@endif
