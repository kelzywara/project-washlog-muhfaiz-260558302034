@extends('layouts.app')

@section('title', 'Uji Livewire | Washlog')

@section('content')
    <div class="mx-auto w-full max-w-lg rounded-[2rem] border border-white/70 bg-white p-6 shadow-2xl shadow-wash-navy/25 sm:p-9">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-wash-blue">Fondasi interaktif</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-wash-navy sm:text-4xl">Uji Livewire Washlog</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Halaman lokal untuk memeriksa render komponen dan interaksi server tanpa menyentuh fitur bisnis.</p>

        <livewire:integration-probe />
    </div>
@endsection
