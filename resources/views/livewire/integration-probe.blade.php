<div class="mt-6 rounded-2xl border border-blue-100 bg-blue-50/70 p-5" data-testid="livewire-probe">
    <p class="text-xs font-bold uppercase tracking-[0.16em] text-wash-blue">Komponen uji</p>
    <p class="mt-2 text-lg font-semibold text-wash-navy" aria-live="polite">Nilai: {{ $count }}</p>
    <button
        type="button"
        wire:click="increment"
        class="mt-4 inline-flex min-h-11 items-center justify-center rounded-full bg-wash-blue px-5 text-sm font-bold text-white transition hover:bg-wash-deep focus-visible:outline-wash-blue"
    >
        Tambah nilai
    </button>
    <button
        type="button"
        wire:click="notifySuccess"
        class="mt-4 inline-flex min-h-11 items-center justify-center rounded-full border border-wash-blue px-5 text-sm font-bold text-wash-blue transition hover:bg-blue-100 focus-visible:outline-wash-blue"
    >
        Uji notifikasi
    </button>
</div>
