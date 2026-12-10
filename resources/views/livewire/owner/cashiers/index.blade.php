<div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-stat-card label="Kasir aktif" :value="number_format($activeCount)" description="Akun yang dapat digunakan untuk masuk" />
        <x-stat-card label="Akun nonaktif" :value="number_format($inactiveCount)" description="Akun tersimpan dan dapat dipulihkan" />
    </div>

    <section class="mt-7" aria-labelledby="cashier-list-heading">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 id="cashier-list-heading" class="text-lg font-semibold text-wash-navy">Daftar kasir</h2>
                <p class="mt-1 text-sm text-slate-500">Akun demo dilindungi dan dikelola melalui perintah khusus.</p>
            </div>
            <x-button :href="route('owner.kasir.create')" class="w-full sm:w-auto" wire:navigate>Tambah Kasir</x-button>
        </div>

        <div class="mb-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end sm:p-5">
            <div class="min-w-0 flex-1 space-y-2">
                <label for="cashier-search" class="block text-sm font-semibold text-slate-700">Cari kasir</label>
                <input id="cashier-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Nama, nomor HP, atau email" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-500 focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10">
            </div>
            <div class="space-y-2 sm:w-52">
                <label for="cashier-status" class="block text-sm font-semibold text-slate-700">Filter status</label>
                <select id="cashier-status" wire:model.live="status" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10">
                    <option value="all">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>
            @if ($search !== '' || $status !== 'all')
                <x-button type="button" variant="outline" size="small" wire:click="resetFilters">Reset</x-button>
            @endif
        </div>

        <p class="mb-3 text-xs text-slate-500" wire:loading wire:target="search,status">Memperbarui daftar kasir...</p>

        @if ($status !== 'inactive')
            @if ($cashiers->isEmpty())
                <x-card class="px-6 py-12 text-center">
                    <h3 class="font-semibold text-wash-navy">{{ $normalizedSearch !== '' ? 'Kasir tidak ditemukan' : 'Belum ada akun kasir' }}</h3>
                    <p class="mt-2 text-sm text-slate-500">Tambahkan akun kasir untuk memberi akses operasional.</p>
                </x-card>
            @else
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($cashiers as $cashier)
                        @php($isProtectedDemo = in_array($cashier->id, $protectedDemoIds, true))
                        <x-card wire:key="active-cashier-{{ $cashier->id }}" class="flex min-w-0 flex-col p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="break-words font-semibold text-wash-navy">{{ $cashier->name }}</h3>
                                    <p class="mt-1 text-sm text-slate-600">{{ $cashier->phone ?: 'Nomor HP belum diisi' }}</p>
                                    <p class="mt-1 break-all text-sm text-slate-500">{{ $cashier->email ?: 'Tanpa email' }}</p>
                                </div>
                                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Aktif</span>
                            </div>
                            <p class="mt-4 text-xs text-slate-500">{{ $isProtectedDemo ? 'Akun demo terlindungi' : 'Akun kasir' }}</p>

                            @unless ($isProtectedDemo)
                                <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                                    <x-button :href="route('owner.kasir.edit', $cashier)" variant="outline" size="small" wire:navigate>Edit</x-button>
                                    <x-button :href="route('owner.kasir.password.edit', $cashier)" variant="outline" size="small" wire:navigate>Atur ulang password</x-button>
                                    <x-button
                                        type="button"
                                        variant="outline"
                                        size="small"
                                        data-swal-livewire-action="deactivateCashier"
                                        data-swal-cashier-id="{{ $cashier->id }}"
                                        data-swal-confirm="Nonaktifkan akses akun kasir {{ $cashier->name }}?"
                                        data-swal-title="Nonaktifkan akun kasir?"
                                        data-swal-confirm-button="Ya, nonaktifkan"
                                        data-swal-danger="true"
                                        data-swal-scroll-return="{{ route('owner.kasir.index', [], false) }}"
                                    >Nonaktifkan</x-button>
                                </div>
                            @endunless
                        </x-card>
                    @endforeach
                </div>

                @if ($cashiers->hasPages())
                    <div class="mt-6">{{ $cashiers->links(data: ['scrollTo' => false]) }}</div>
                @endif
            @endif
        @endif

        @if ($status !== 'active')
            @if ($deletedCashiers->isNotEmpty())
                <h2 class="mb-4 mt-9 text-lg font-semibold text-wash-navy">Akun nonaktif</h2>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($deletedCashiers as $cashier)
                        @php($isProtectedDemo = in_array($cashier->id, $protectedDemoIds, true))
                        <x-card wire:key="inactive-cashier-{{ $cashier->id }}" class="flex items-center justify-between gap-4 p-5">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-wash-navy">{{ $cashier->name }}</p>
                                <p class="text-sm text-slate-500">{{ $cashier->phone ?: 'Nomor HP belum diisi' }}</p>
                                <span class="text-xs font-semibold text-slate-500">Nonaktif</span>
                            </div>
                            @unless ($isProtectedDemo)
                                <x-button
                                    type="button"
                                    variant="outline"
                                    size="small"
                                    data-swal-livewire-action="restoreCashier"
                                    data-swal-cashier-id="{{ $cashier->id }}"
                                    data-swal-confirm="Pulihkan akun kasir {{ $cashier->name }}?"
                                    data-swal-title="Pulihkan akun kasir?"
                                    data-swal-confirm-button="Ya, pulihkan"
                                    data-swal-scroll-return="{{ route('owner.kasir.index', [], false) }}"
                                >Pulihkan</x-button>
                            @endunless
                        </x-card>
                    @endforeach
                </div>

                @if ($deletedCashiers->hasPages())
                    <div class="mt-6">{{ $deletedCashiers->links(data: ['scrollTo' => false]) }}</div>
                @endif
            @elseif ($status === 'inactive')
                <x-card class="px-6 py-12 text-center">
                    <h3 class="font-semibold text-wash-navy">{{ $normalizedSearch !== '' ? 'Kasir tidak ditemukan' : 'Belum ada akun nonaktif' }}</h3>
                    <p class="mt-2 text-sm text-slate-500">Akun kasir yang dinonaktifkan akan tampil di sini.</p>
                </x-card>
            @endif
        @endif
    </section>
</div>
