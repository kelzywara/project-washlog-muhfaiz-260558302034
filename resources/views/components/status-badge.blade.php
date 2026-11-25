@props(['status'])

@php
    $statuses = [
        'diterima' => ['label' => 'Diterima', 'classes' => 'bg-blue-100 text-blue-900 ring-blue-700/10'],
        'diproses' => ['label' => 'Diproses', 'classes' => 'bg-amber-100 text-amber-950 ring-amber-700/15'],
        'siap_diambil' => ['label' => 'Siap diambil', 'classes' => 'bg-sky-100 text-sky-950 ring-sky-700/10'],
        'selesai' => ['label' => 'Selesai', 'classes' => 'bg-emerald-100 text-emerald-950 ring-emerald-700/10'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'classes' => 'bg-rose-100 text-rose-950 ring-rose-700/10'],
    ];
    $currentStatus = $statuses[$status] ?? ['label' => 'Status tidak diketahui', 'classes' => 'bg-slate-100 text-slate-800 ring-slate-700/10'];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset', $currentStatus['classes']]) }}>
    {{ $currentStatus['label'] }}
</span>
