<div>
    <x-card class="p-5 sm:p-7">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div><dt class="text-sm text-slate-500">Nama</dt><dd class="mt-1 font-semibold text-wash-navy">{{ $customer->user?->name ?? $customer->name }}</dd></div>
            <div><dt class="text-sm text-slate-500">Nomor HP</dt><dd class="mt-1 font-semibold text-slate-800">{{ $customer->user?->phone ?? $customer->phone ?: 'Belum diisi' }}</dd></div>
            <div><dt class="text-sm text-slate-500">Akun login</dt><dd class="mt-1 font-semibold text-slate-800">{{ $customer->user_id ? 'Terhubung' : 'Tidak terhubung' }}</dd></div>
            <div><dt class="text-sm text-slate-500">Alamat</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $customer->address ?: 'Belum diisi' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-sm text-slate-500">Catatan</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $customer->notes ?: 'Belum ada catatan' }}</dd></div>
        </dl>

        <section class="mt-7 border-t border-slate-100 pt-5" aria-labelledby="order-history-heading">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div><h2 id="order-history-heading" class="text-lg font-semibold text-wash-navy">Riwayat Pesanan</h2><p class="mt-1 text-sm text-slate-500">Menampilkan hingga 10 order terbaru beserta detail item.</p></div>
            </div>

            @if ($customer->orders->isEmpty())
                <p class="rounded-2xl bg-slate-50 px-4 py-5 text-sm text-slate-500">Belum ada order terkait.</p>
            @else
                <div class="space-y-4">
                    @foreach ($customer->orders as $order)
                        @php($isOrderCreator = auth()->user()->role === 'kasir' && $order->created_by === auth()->id())
                        @php($canEditOrder = $isOrderCreator && ! $order->trashed() && $order->status === 'diterima' && $order->payments->isEmpty())
                        <article wire:key="customer-order-{{ $order->id }}" class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <h3 class="break-all font-bold text-wash-navy">{{ $order->order_number }}</h3>
                                    <p class="mt-1 text-sm text-slate-600">{{ app(\App\Services\OrderDateFormatter::class)->formatReceivedAt($order->received_at) }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-wash-blue">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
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
                                @if ($isOrderCreator && ! $order->trashed())
                                    <div class="flex flex-wrap gap-2">
                                        <x-button :href="route('kasir.order.show', $order)" variant="outline" size="small">Lihat Detail</x-button>
                                        @if ($canEditOrder)
                                            <x-button :href="route('kasir.order.edit', $order)" size="small">Edit Pesanan</x-button>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @if ($isOrderCreator && ! $canEditOrder && ! $order->trashed())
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
