<div>
    <x-card class="p-5 sm:p-7">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div><dt class="text-sm text-slate-500">Nama</dt><dd class="mt-1 font-semibold text-wash-navy">{{ $customer->user?->name ?? $customer->name }}</dd></div>
            <div><dt class="text-sm text-slate-500">Nomor HP</dt><dd class="mt-1 font-semibold text-slate-800">{{ $customer->user?->phone ?? $customer->phone ?: 'Belum diisi' }}</dd></div>
            <div><dt class="text-sm text-slate-500">Akun login</dt><dd class="mt-1 font-semibold text-slate-800">{{ $customer->user_id ? 'Terhubung' : 'Tidak terhubung' }}</dd></div>
            <div><dt class="text-sm text-slate-500">Alamat</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $customer->address ?: 'Belum diisi' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-sm text-slate-500">Catatan</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $customer->notes ?: 'Belum ada catatan' }}</dd></div>
        </dl>

        @if (auth()->user()->role === 'owner' && ! $customer->user_id)
            <section class="mt-7 border-t border-slate-100 pt-5" aria-labelledby="history-link-heading">
                <h2 id="history-link-heading" class="text-lg font-semibold text-wash-navy">Tautkan riwayat ke akun pelanggan</h2>
                @if ($customer->history_user_id)
                    <p class="mt-2 text-sm text-slate-600" role="status">Riwayat sudah ditautkan. Verifikasi owner tercatat.</p>
                @elseif ($customer->orders->isNotEmpty())
                    <p class="mt-2 text-sm text-slate-600">Periksa kecocokan nota dan identitas secara langsung. Konfirmasi bahwa pelanggan dapat masuk ke akun tujuan sebelum memberikan akses riwayat.</p>
                    <form wire:submit="linkHistory" wire:confirm="Berikan akun ini akses ke riwayat pesanan pelanggan?" class="mt-4 grid gap-4 sm:grid-cols-2">
                        <x-form-input name="historyEmail" label="Email akun tujuan" type="email" wire:model="historyEmail" required />
                        <x-form-input name="historyOrderNumber" label="Nomor pada nota" wire:model="historyOrderNumber" required />
                        <x-form-input name="ownerPassword" label="Kata sandi owner" type="password" autocomplete="current-password" wire:model="ownerPassword" required />
                        <div>
                            <label class="flex items-start gap-2 text-sm text-slate-700" for="identityVerified">
                                <input type="checkbox" id="identityVerified" wire:model="identityVerified" required aria-invalid="{{ $errors->has('identityVerified') ? 'true' : 'false' }}" @error('identityVerified') aria-describedby="identity-verified-error" @enderror>
                                <span>Saya sudah memeriksa identitas, nota, dan akun tujuan.</span>
                            </label>
                            @error('identityVerified')<p id="identity-verified-error" class="mt-2 text-sm text-rose-700" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2"><x-button type="submit" wire:loading.attr="disabled" wire:target="linkHistory">Tautkan riwayat</x-button></div>
                    </form>
                @else
                    <p class="mt-2 text-sm text-slate-600">Profil ini belum memiliki nota untuk diverifikasi.</p>
                @endif
            </section>
        @endif

        @if ($canResetCustomerPassword)
            <section class="mt-7 border-t border-slate-100 pt-5" aria-labelledby="customer-password-reset-heading">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 id="customer-password-reset-heading" class="text-lg font-semibold text-wash-navy">Reset password akun pelanggan</h2>
                        <p class="mt-1 text-sm text-slate-600">Buat password sementara otomatis untuk pelanggan. Password hanya ditampilkan satu kali saja.</p>
                    </div>
                    <x-button
                        type="button"
                        variant="secondary"
                        class="w-full shrink-0 sm:w-auto"
                        wire:click="resetCustomerPassword"
                        wire:confirm="Buat password sementara baru untuk akun pelanggan {{ $customer->user?->name ?? $customer->name }}?"
                        wire:loading.attr="disabled"
                        wire:target="resetCustomerPassword"
                    >
                        <span wire:loading.remove wire:target="resetCustomerPassword">Buat Password Sementara</span>
                        <span wire:loading wire:target="resetCustomerPassword">Membuat…</span>
                    </x-button>
                </div>

                @if ($temporaryPassword !== null)
                    <div class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-950" role="status" data-temporary-password>
                        <p class="text-xs font-bold uppercase tracking-wide">Password sementara (ditampilkan satu kali saja)</p>
                        <p class="mt-2 select-all break-all rounded-xl bg-white px-4 py-3 font-mono text-base font-bold text-wash-navy">{{ $temporaryPassword }}</p>
                        <p class="mt-2 text-xs leading-5 text-amber-900">Segera salin dan berikan ke pelanggan. Setelah halaman dimuat ulang, password ini tidak dapat dilihat lagi.</p>
                    </div>
                @endif
            </section>
        @elseif (auth()->user()->role === 'owner' && $isProtectedDemoCustomer)
            <section class="mt-7 border-t border-slate-100 pt-5">
                <p class="text-sm text-slate-500">Akun demo pelanggan terlindungi dan password-nya tidak dapat diatur ulang dari halaman ini.</p>
            </section>
        @endif

        <section class="mt-7 border-t border-slate-100 pt-5" aria-labelledby="order-history-heading">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div><h2 id="order-history-heading" class="text-lg font-semibold text-wash-navy">Riwayat Pesanan</h2><p class="mt-1 text-sm text-slate-500">Menampilkan hingga 10 order terbaru beserta detail item.</p></div>
            </div>

            @if ($customer->orders->isEmpty())
                <p class="rounded-2xl bg-slate-50 px-4 py-5 text-sm text-slate-500">Belum ada order terkait.</p>
            @else
                <div class="space-y-4">
                    @foreach ($customer->orders as $order)
                        @php($canManageOrder = ! auth()->user()->trashed() && in_array(auth()->user()->role, ['kasir', 'owner'], true))
                        @php($canEditOrder = $canManageOrder && ! $order->trashed() && $order->status === 'diterima' && $order->payments->isEmpty())
                        <article wire:key="customer-order-{{ $order->id }}" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <h3 class="break-all font-bold text-wash-navy">{{ $order->order_number }}</h3>
                                    <p class="mt-1 text-sm text-slate-600">{{ app(\App\Services\OrderDateFormatter::class)->formatReceivedAt($order->received_at) }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-wash-ink">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                                    @if ($order->trashed())<span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Diarsipkan</span>@endif
                                </div>
                            </div>

                            <div class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                                @foreach ($order->items as $item)
                                    <div wire:key="order-item-{{ $item->id }}" class="flex min-w-0 flex-col gap-2 rounded-xl bg-slate-50 px-3 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                        <div class="min-w-0"><p class="break-words font-semibold text-slate-800">{{ $item->service_name }}</p><p class="mt-1 text-sm text-slate-600">{{ rtrim(rtrim($item->quantity, '0'), '.') }} {{ $item->unit }} × {{ app(\App\Services\OrderPricing::class)->formatRupiah((string) $item->unit_price) }}</p></div>
                                        <p class="shrink-0 font-semibold text-slate-800">{{ app(\App\Services\OrderPricing::class)->formatRupiah((string) $item->line_total) }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <div><p class="text-sm text-slate-500">Total order</p><p class="mt-1 text-lg font-bold text-wash-navy">{{ app(\App\Services\OrderPricing::class)->formatRupiah((string) $order->total_amount) }}</p></div>
                                @if ($canManageOrder && ! $order->trashed())
                                    <div class="flex flex-wrap gap-2">
                                        <x-button :href="route('kasir.order.show', $order)" variant="outline" size="small">Lihat Detail</x-button>
                                        @if ($canEditOrder)
                                            <x-button :href="route('kasir.order.edit', $order)" size="small">Edit Pesanan</x-button>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @if ($canManageOrder && ! $canEditOrder && ! $order->trashed())
                                <p class="mt-3 text-sm text-slate-500">{{ $order->status !== 'diterima' ? 'Edit dikunci karena order tidak lagi berstatus diterima.' : 'Edit dikunci karena order sudah memiliki catatan pembayaran.' }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="mt-6 flex flex-wrap gap-3 border-t border-slate-100 pt-5">
            <x-button :href="$editRoute" variant="outline" wire:navigate>Edit Data Pelanggan</x-button>
            <x-button :href="$indexRoute" variant="outline" wire:navigate>Kembali ke Daftar</x-button>
        </div>
    </x-card>
</div>
