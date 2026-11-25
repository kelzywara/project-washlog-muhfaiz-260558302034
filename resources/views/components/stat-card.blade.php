@props(['label', 'value', 'description' => null, 'icon' => null])

<x-card {{ $attributes->class(['relative overflow-hidden border-l-4 border-l-wash-gold p-5 sm:p-6']) }}>
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
            <p class="mt-3 text-3xl font-extrabold leading-none tracking-tight text-wash-navy tabular-nums sm:text-4xl">{{ $value }}</p>
            @if ($description)
                <p class="mt-2 text-sm text-slate-500">{{ $description }}</p>
            @endif
        </div>
        @if ($icon)
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-blue-50 text-wash-blue" aria-hidden="true">
                {{ $icon }}
            </span>
        @endif
    </div>
</x-card>
