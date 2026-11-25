@props(['href' => null, 'variant' => 'primary', 'type' => 'button', 'size' => 'normal'])

@php
    $variantClasses = [
        'primary' => 'bg-wash-gold text-wash-navy shadow-sm shadow-wash-navy/10 hover:bg-amber-300',
        'secondary' => 'border border-slate-200 bg-white text-wash-navy hover:border-wash-blue/40 hover:bg-wash-soft',
        'light' => 'bg-white text-wash-navy shadow-sm shadow-wash-navy/10 hover:bg-wash-soft',
        'outline' => 'border border-slate-300 bg-transparent text-wash-navy hover:border-wash-blue hover:bg-wash-soft/70',
        'danger' => 'border border-rose-200 bg-white text-rose-700 hover:border-rose-300 hover:bg-rose-50',
    ];
    $sizeClasses = [
        'normal' => 'px-6 py-3 text-sm sm:text-base',
        'small' => 'px-4 py-2 text-sm',
    ];
    $classes = 'wash-press inline-flex min-h-11 items-center justify-center gap-2 rounded-full font-semibold transition duration-150 hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue disabled:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$classes, $variantClasses[$variant] ?? $variantClasses['primary'], $sizeClasses[$size] ?? $sizeClasses['normal']]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$classes, $variantClasses[$variant] ?? $variantClasses['primary'], $sizeClasses[$size] ?? $sizeClasses['normal']]) }}>
        {{ $slot }}
    </button>
@endif
