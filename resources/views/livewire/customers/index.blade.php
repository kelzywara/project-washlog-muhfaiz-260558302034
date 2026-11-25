<div>
    <x-stat-card label="Jumlah pelanggan" :value="number_format($customerCount)" description="Data profil yang tersimpan" />

    <section class="mt-7" aria-labelledby="customer-list-heading">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 id="customer-list-heading" class="text-lg font-semibold text-wash-navy">Daftar pelanggan</h2>
                <p class="mt-1 text-sm text-slate-500">Profil tetap berdiri sendiri dan tidak ditautkan otomatis berdasarkan nomor HP atau email.</p>
            </div>
            <x-button :href="$createRoute" class="w-full sm:w-auto" wire:navigate>Tambah Pelanggan</x-button>
        </div>

        <x-card class="mb-5 p-4 sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="min-w-0 flex-1 space-y-2">
                    <label for="customer-search" class="block text-sm font-semibold text-slate-700">Cari pelanggan</label>
                    <input id="customer-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Nama atau nomor HP" class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-wash-blue focus:ring-4 focus:ring-wash-blue/10">
                </div>
                @if ($search !== '')
                    <x-button type="button" variant="outline" size="small" wire:click="resetSearch">Reset</x-button>
                @endif
            </div>
        </x-card>

        <p class="mb-3 text-xs text-slate-500" wire:loading wire:target="search">Memperbarui daftar pelanggan…</p>

        @if ($customers->isEmpty())
            <x-card class="px-6 py-12 text-center">
                <h3 class="font-semibold text-wash-navy">{{ $normalizedSearch !== '' ? 'Pelanggan tidak ditemukan' : 'Belum ada data pelanggan' }}</h3>
                <p class="mt-2 text-sm text-slate-500">{{ $normalizedSearch !== '' ? 'Coba kata kunci lain.' : 'Tambahkan profil pelanggan untuk pencatatan laundry.' }}</p>
            </x-card>
        @else
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($customers as $customer)
                    <x-card wire:key="customer-{{ $customer->id }}" class="flex min-w-0 flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="break-words font-semibold text-wash-navy">{{ $customer->user?->name ?? $customer->name }}</h3>
                                <p class="mt-1 text-sm text-slate-600">{{ $customer->user?->phone ?? $customer->phone ?: 'Tanpa nomor HP' }}</p>
                                <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $customer->address ?: 'Alamat belum diisi' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold {{ $customer->user_id ? 'bg-blue-50 text-wash-blue' : 'bg-slate-100 text-slate-600' }}">
                                {{ $customer->user_id ? 'Akun login' : 'Profil saja' }}
                            </span>
                        </div>

                        <p class="mt-4 text-xs text-slate-500">{{ number_format($customer->orders_count) }} pesanan terkait</p>

                        <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                            <x-button :href="route(auth()->user()->role.'.pelanggan.show', $customer)" variant="outline" size="small" wire:navigate>Detail</x-button>
                            <x-button :href="route(auth()->user()->role.'.pelanggan.edit', $customer)" variant="outline" size="small" wire:navigate>Edit</x-button>
                            @if ($customer->orders_count === 0 && $customer->user_id === null)
                                <x-button
                                    type="button"
                                    variant="outline"
                                    size="small"
                                    data-swal-livewire-action="deleteCustomer"
                                    data-swal-customer-id="{{ $customer->id }}"
                                    data-swal-confirm="Hapus data pelanggan {{ $customer->name }}? Tindakan ini tidak dapat dibatalkan."
                                    data-swal-title="Hapus data pelanggan?"
                                    data-swal-confirm-button="Ya, hapus"
                                    data-swal-danger="true"
                                >Hapus</x-button>
                            @endif
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if ($customers->hasPages())
                <div class="mt-6">{{ $customers->links() }}</div>
            @endif
        @endif
    </section>
</div>
