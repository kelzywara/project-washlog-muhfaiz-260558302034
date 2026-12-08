@props(['href' => null, 'label', 'active' => false, 'disabled' => false, 'badge' => null, 'compact' => false, 'navigate' => false, 'dark' => false])

@php
    $baseClasses = $compact
        ? 'group flex min-h-12 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-[10px] font-semibold transition duration-150'
        : 'group flex min-h-12 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition duration-150';
    $stateClasses = $active
        ? ($dark ? 'bg-wash-gold text-wash-navy shadow-sm' : 'bg-wash-ink text-white shadow-sm shadow-wash-blue/20')
        : ($dark ? 'text-slate-300 hover:bg-white/10 hover:text-white' : 'text-slate-600 hover:bg-wash-soft hover:text-wash-navy');
    $iconClasses = $active ? ($dark ? 'text-wash-navy' : 'text-wash-gold') : ($dark ? 'text-slate-300 group-hover:text-wash-gold' : 'text-wash-ink');
@endphp

@if ($disabled || ! $href)
    <span {{ $attributes->class([$baseClasses, 'cursor-not-allowed text-slate-400', 'min-w-0' => $compact]) }} aria-disabled="true">
        <span class="grid {{ $compact ? 'size-5 rounded-md text-[8px]' : 'size-8 rounded-lg text-xs' }} shrink-0 place-items-center bg-slate-100 font-bold text-slate-500" aria-hidden="true">{{ mb_substr($label, 0, 1) }}</span>
        <span class="{{ $compact ? 'max-w-full truncate leading-tight' : 'min-w-0 flex-1 truncate' }}">{{ $label }}</span>
        @if ($badge && ! $compact)
            <span class="shrink-0 rounded-full bg-slate-100 px-2 py-1 text-[9px] font-semibold text-slate-500">{{ $badge }}</span>
        @endif
    </span>
@else
    <a href="{{ $href }}" @if ($navigate) wire:navigate @endif @if ($active) aria-current="page" @endif {{ $attributes->class([$baseClasses, $stateClasses, 'wash-press']) }}>
        <svg class="{{ $compact ? 'size-5' : 'size-[1.15rem]' }} shrink-0 {{ $iconClasses }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            @if ($label === 'Dashboard' || $label === 'Ringkasan')
                <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 10.5 8.25-6.75 8.25 6.75v9a.75.75 0 0 1-.75.75H4.5a.75.75 0 0 1-.75-.75v-9Z"/><path stroke-linecap="round" d="M9 20.25v-6h6v6"/>
            @elseif ($label === 'Layanan')
                <rect x="4" y="3.75" width="16" height="16.5" rx="3"/><circle cx="12" cy="13" r="4.25"/><path stroke-linecap="round" d="M8 7.5h.01M11 7.5h.01"/>
            @elseif ($label === 'Kasir' || $label === 'Order Baru')
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8.25h16v11H4zM7 8.25V6a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2.25M8 12h8M8 15.5h4"/><path stroke-linecap="round" d="M17 15.5h.01"/>
            @elseif ($label === 'Pelanggan')
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 19.25v-1.5a3.25 3.25 0 0 0-3.25-3.25h-5.5A3.25 3.25 0 0 0 4 17.75v1.5M10 11.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM16 4.75a3.5 3.5 0 0 1 0 6.75m1.5 3.25a3.25 3.25 0 0 1 2.5 3.16v1.34"/>
            @elseif ($label === 'Laporan')
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.25V12m5 7.25V5.5m5 13.75v-9m5 9V3.75M2.75 20.25h18.5"/>
            @elseif ($label === 'Pengeluaran')
                <rect x="3.75" y="6.25" width="16.5" height="11.5" rx="2"/><circle cx="12" cy="12" r="2.25"/><path stroke-linecap="round" d="M7 9.5v5M17 9.5v5"/>
            @elseif ($label === 'Prediksi')
                <path stroke-linecap="round" stroke-linejoin="round" d="m4 17 5-5 3.5 3.5L20 7.5M14.5 7.5H20V13"/>
            @elseif ($label === 'Chatbot FAQ')
                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.5h13.5A2.25 2.25 0 0 1 21 7.75v7.5a2.25 2.25 0 0 1-2.25 2.25H11l-5.5 3v-3h-.25A2.25 2.25 0 0 1 3 15.25v-7.5A2.25 2.25 0 0 1 5.25 5.5Z"/><path stroke-linecap="round" d="M7.5 10h9M7.5 13h6"/>
            @elseif ($label === 'Notifikasi')
                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/>
            @elseif ($label === 'Profil')
                <circle cx="12" cy="8" r="3.25"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 20a7 7 0 0 1 14 0"/>
            @else
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 6.75h15M4.5 12h15M4.5 17.25h15"/><circle cx="7" cy="6.75" r=".7" fill="currentColor"/><circle cx="7" cy="12" r=".7" fill="currentColor"/><circle cx="7" cy="17.25" r=".7" fill="currentColor"/>
            @endif
        </svg>
        <span class="{{ $compact ? 'max-w-full truncate leading-tight' : 'min-w-0 flex-1 truncate' }}">{{ $label }}</span>
    </a>
@endif
