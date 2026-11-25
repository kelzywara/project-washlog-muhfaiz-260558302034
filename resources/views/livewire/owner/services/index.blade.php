<div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-stat-card label="Layanan aktif" :value="number_format($activeCount)" description="Tersedia untuk operasional laundry" />
        <x-stat-card label="Layanan nonaktif" :value="number_format($inactiveCount)" description="Tetap tersimpan untuk menjaga riwayat" />
    </div>

    <section class="mt-7" aria-labelledby="service-list-heading">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 id="service-list-heading" class="text-lg font-semibold text-wash-navy">Daftar layanan</h2>
                <p class="mt-1 text-sm text-slate-500">Harga yang diubah hanya berlaku untuk order baru.</p>
            </div>
            <x-button :href="route('owner.layanan.create')" class="w-full sm:w-auto" wire:navigate>
                <span aria-hidden="true">＋</span>
                Tambah Layanan
            </x-button>
        </div>

        <div class="mb-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end sm:p-5">
            <div class="min-w-0 flex-1 space-y-2">
                <label for="service-search" class="block text-sm font-semibold text-slate-700">Cari layanan</label>
                <input id="service-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Contoh: Cuci kiloan" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10">
            </div>
            <div class="space-y-2 sm:w-52">
                <label for="service-status" class="block text-sm font-semibold text-slate-700">Status layanan</label>
                <select id="service-status" wire:model.live="status" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10">
                    <option value="all">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>
            @if ($search !== '' || $status !== 'all')
                <x-button type="button" variant="outline" size="small" wire:click="resetFilters">Reset</x-button>
            @endif
        </div>

        <p class="mb-3 text-xs text-slate-500" wire:loading wire:target="search,status">Memperbarui daftar layanan…</p>

        @if ($services->isEmpty())
            <x-card class="grid min-h-64 place-items-center px-6 py-12 text-center">
                <div class="max-w-sm">
                    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-blue-50 text-2xl text-wash-blue" aria-hidden="true">✦</span>
                    <h3 class="mt-4 font-semibold text-wash-navy">{{ $normalizedSearch !== '' || $status !== 'all' ? 'Layanan tidak ditemukan' : 'Belum ada layanan' }}</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        {{ $normalizedSearch !== '' || $status !== 'all' ? 'Coba kata kunci atau filter lain.' : 'Tambahkan layanan pertama agar daftar harga laundry siap dikelola.' }}
                    </p>
                    @if ($normalizedSearch === '' && $status === 'all')
                        <x-button :href="route('owner.layanan.create')" class="mt-5" wire:navigate>Tambah Layanan</x-button>
                    @endif
                </div>
            </x-card>
        @else
            <div class="grid min-w-0 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($services as $service)
                    <x-card wire:key="service-{{ $service->id }}" class="flex min-w-0 flex-col p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="break-words text-lg font-semibold text-wash-navy">{{ $service->name }}</h3>
                                <p class="mt-1 break-words text-sm text-slate-500">{{ $service->description ?: 'Tanpa deskripsi' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $service->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <div class="mt-6 rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Harga per {{ $service->unit }}</p>
                            <p class="mt-1 break-words text-2xl font-bold tracking-tight text-wash-blue">Rp {{ number_format((float) $service->price, 2, ',', '.') }}</p>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-slate-500">Satuan</dt>
                                <dd class="mt-1 font-semibold text-slate-800">{{ ['kg' => 'Kilogram', 'item' => 'Item', 'package' => 'Paket'][$service->unit] }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Estimasi</dt>
                                <dd class="mt-1 font-semibold text-slate-800">{{ $service->estimated_duration_hours ? $service->estimated_duration_hours.' jam' : 'Belum diatur' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-6 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                            <x-button :href="route('owner.layanan.edit', $service)" variant="outline" size="small" wire:navigate>Edit</x-button>
                            <x-button
                                type="button"
                                variant="{{ $service->is_active ? 'outline' : 'primary' }}"
                                size="small"
                                data-swal-livewire-action="setServiceStatus"
                                data-swal-service-id="{{ $service->id }}"
                                data-swal-service-status="{{ $service->is_active ? 'false' : 'true' }}"
                                data-swal-confirm="{{ ($service->is_active ? 'Nonaktifkan' : 'Aktifkan kembali').' layanan '.$service->name.'?' }}"
                                data-swal-title="Konfirmasi perubahan layanan"
                                data-swal-confirm-button="{{ $service->is_active ? 'Ya, nonaktifkan' : 'Ya, aktifkan kembali' }}"
                                data-swal-danger="{{ $service->is_active ? 'true' : 'false' }}"
                            >{{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan kembali' }}</x-button>
                            <x-button
                                type="button"
                                variant="danger"
                                size="small"
                                data-swal-livewire-action="deleteService"
                                data-swal-service-id="{{ $service->id }}"
                                data-swal-title="Hapus layanan secara permanen?"
                                data-swal-confirm='Layanan &quot;{{ $service->name }}&quot; akan dihapus dan tidak dapat dikembalikan.'
                                data-swal-confirm-button="Ya, Hapus Permanen"
                                data-swal-cancel-button="Batal"
                                data-swal-danger="true"
                                wire:loading.attr="disabled"
                                wire:target="deleteService({{ $service->id }})"
                            >Hapus Permanen</x-button>
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if ($services->hasPages())
                <div class="mt-6">{{ $services->links() }}</div>
            @endif
        @endif
    </section>
</div>
