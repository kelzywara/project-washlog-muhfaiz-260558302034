<div>
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Pesanan diterima" :value="$statusCounts['diterima']" description="Menunggu mulai diproses" />
        <x-stat-card label="Sedang diproses" :value="$statusCounts['diproses']" description="Sedang dikerjakan" />
        <x-stat-card label="Siap diambil" :value="$statusCounts['siap_diambil']" description="Menunggu diambil pelanggan" />
    </div>

    <x-card class="mt-7 overflow-hidden p-0">
        <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:px-7">
            <div>
                <h2 class="font-semibold text-wash-navy">Antrean dan riwayat transaksi</h2>
                <p class="mt-1 text-sm text-slate-500">Cari dan proses pesanan dari seluruh antrean.</p>
            </div>
            <x-button :href="route('kasir.order.create')" size="small">Order Baru</x-button>
        </div>

        <div class="grid gap-3 border-b border-slate-100 px-5 py-4 sm:grid-cols-2 sm:px-7">
            <x-form-input name="search" label="Nomor pesanan atau nama pelanggan" type="search" maxlength="80" wire:model.live.debounce.300ms="search" />
            <div class="space-y-2">
                <label for="queue-status" class="block text-sm font-semibold text-slate-700">Status pesanan</label>
                <select id="queue-status" wire:model.live="statusFilter" class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900">
                    @foreach ($filters as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <p wire:loading wire:target="search,statusFilter" role="status" class="text-sm text-slate-600">Memuat hasil…</p>
        </div>

        @forelse ($orders as $order)
            <article wire:key="cashier-queue-order-{{ $order->id }}" class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 last:border-b-0 sm:px-7 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('kasir.order.show', $order) }}" class="max-w-full break-all font-bold text-wash-navy hover:text-wash-ink">{{ $order->order_number }}</a>
                        <x-status-badge :status="$order->status" />
                        <span @class([
                            'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset',
                            'bg-slate-100 text-slate-800 ring-slate-700/10' => in_array($paymentStatuses[$order->id], ['Belum Bayar', 'Tidak ditagih', 'Tanpa tagihan'], true),
                            'bg-amber-100 text-amber-950 ring-amber-700/15' => $paymentStatuses[$order->id] === 'Bayar Sebagian',
                            'bg-emerald-100 text-emerald-950 ring-emerald-700/10' => $paymentStatuses[$order->id] === 'Lunas',
                        ]) aria-label="Status pembayaran: {{ $paymentStatuses[$order->id] }}">
                            {{ $paymentStatuses[$order->id] }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm font-semibold text-slate-700">{{ $order->customer->name }} <span class="font-normal text-slate-500">&middot; {{ app(\App\Services\OrderDateFormatter::class)->formatReceivedAt($order->received_at) }}</span></p>
                    <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                        @foreach ($order->items as $item)
                            <li>{{ $item->service_name }} &middot; {{ rtrim(rtrim((string) $item->quantity, '0'), '.') }} {{ $item->unit }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-button :href="route('kasir.order.show', $order)" variant="secondary" size="small">Buka Detail</x-button>
                    @if ($status !== 'aktif')
                        <x-button :href="route('kasir.order.receipt', $order)" variant="outline" size="small">Lihat nota</x-button>
                    @endif
                </div>
            </article>
        @empty
            <div class="grid min-h-64 place-items-center px-5 py-10 text-center">
                <div class="max-w-sm">
                    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-blue-50 text-wash-ink" aria-hidden="true">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.75h16v12.5H4zM8 9.5h8M8 13h5"/><path stroke-linecap="round" d="M7 3.75v4M17 3.75v4"/></svg>
                    </span>
                    <h2 class="mt-4 font-semibold text-wash-navy">{{ $status === 'aktif' && $search === '' ? 'Antrean masih kosong' : 'Pesanan tidak ditemukan' }}</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-500">{{ $status === 'aktif' && $search === '' ? 'Pesanan aktif yang kamu buat akan tampil di sini.' : 'Ubah kata kunci atau status untuk melihat transaksi lain.' }}</p>
                </div>
            </div>
        @endforelse
    </x-card>

    @if ($orders->hasPages())
        <div class="mt-5">{{ $orders->links(data: ['scrollTo' => false]) }}</div>
    @endif
</div>
