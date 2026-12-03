<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(20rem,0.8fr)]">
    <x-card class="min-w-0 p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-wash-navy">Daftar pengeluaran</h2>
            <x-button :href="route('owner.reports.index')" variant="secondary" size="small" wire:navigate>Lihat laporan</x-button>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <x-form-input name="search" label="Cari nama atau kategori" type="search" maxlength="80" wire:model.live.debounce.300ms="search" />
            <x-form-input name="month" label="Bulan pengeluaran" type="month" wire:model.live="month" />
        </div>
        <p wire:loading wire:target="search,month" role="status" class="mt-3 text-sm text-slate-600">Memuat pengeluaran…</p>

        <ul class="mt-4 divide-y divide-slate-200">
            @forelse ($expenses as $expense)
                <li wire:key="expense-{{ $expense->id }}" class="py-4">
                    <div class="flex flex-wrap items-start justify-between gap-2 sm:gap-4">
                        <div class="min-w-0">
                            <h3 class="break-words font-semibold text-wash-navy">{{ $expense->title }}</h3>
                            <p class="break-words text-sm text-slate-600">{{ $expense->category }} · {{ $expense->expense_date->format('d/m/Y') }}</p>
                            @if ($expense->notes)<p class="mt-1 break-words text-sm text-slate-600">{{ $expense->notes }}</p>@endif
                        </div>
                        <p class="font-semibold text-wash-navy">{{ $pricing->formatRupiah($expense->amount) }}</p>
                    </div>
                    <button type="button" wire:click="edit({{ $expense->id }})" wire:loading.attr="disabled" wire:target="edit" class="mt-2 min-h-11 rounded-full px-3 text-sm font-semibold text-wash-deep underline" aria-label="Koreksi {{ $expense->title }}">Koreksi</button>
                    @if ($expense->corrections)
                        <details class="mt-1 text-sm text-slate-700">
                            <summary class="min-h-8 cursor-pointer">Riwayat koreksi ({{ count($expense->corrections) }})</summary>
                            <ul class="space-y-2 border-l border-slate-200 pl-3">
                                @foreach (array_reverse($expense->corrections) as $change)
                                    <li class="break-words">{{ \Carbon\CarbonImmutable::parse($change['corrected_at'])->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ $change['reason'] }} · Sebelumnya {{ $pricing->formatRupiah((string) $change['previous']['amount']) }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </li>
            @empty
                <li class="py-8 text-sm text-slate-600">Belum ada pengeluaran yang cocok. Tambahkan pengeluaran atau ubah filter.</li>
            @endforelse
        </ul>
        @if ($expenses->hasPages())<div class="mt-4">{{ $expenses->links() }}</div>@endif
    </x-card>

    <x-card class="self-start p-5 sm:p-6">
        <h2 class="font-semibold text-wash-navy">{{ $editingId ? 'Koreksi pengeluaran' : 'Tambah pengeluaran' }}</h2>
        <form wire:submit="save" @if ($editingId) wire:confirm="Simpan koreksi dan perbarui laporan pengeluaran?" @endif class="mt-4 space-y-4">
            <x-form-input name="entry.title" label="Nama pengeluaran" maxlength="150" wire:model="entry.title" required />
            <x-form-input name="entry.category" label="Kategori" maxlength="100" wire:model="entry.category" required />
            <x-form-input name="entry.amount" label="Nominal (Rp)" inputmode="decimal" maxlength="13" wire:model="entry.amount" required />
            <x-form-input name="entry.expense_date" label="Tanggal pengeluaran" type="date" :max="now('Asia/Jakarta')->toDateString()" wire:model="entry.expense_date" required />
            <x-form-input name="entry.notes" label="Catatan (opsional)" maxlength="1000" wire:model="entry.notes" />
            @if ($editingId)
                <x-form-input name="correctionReason" label="Alasan koreksi" maxlength="500" wire:model="correctionReason" required />
            @endif
            <div class="flex flex-wrap gap-2">
                <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ $editingId ? 'Simpan koreksi' : 'Catat pengeluaran' }}</x-button>
                @if ($editingId)<x-button type="button" variant="outline" wire:click="cancelEdit">Batal</x-button>@endif
            </div>
            <p wire:loading wire:target="save" role="status" class="text-sm text-slate-600">Menyimpan pengeluaran…</p>
        </form>
    </x-card>
</div>
