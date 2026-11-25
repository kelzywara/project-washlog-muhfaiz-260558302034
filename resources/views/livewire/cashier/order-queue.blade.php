<div>
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Pesanan diterima" :value="$statusCounts['diterima']" description="Menunggu mulai diproses" />
        <x-stat-card label="Sedang diproses" :value="$statusCounts['diproses']" description="Sedang dikerjakan" />
        <x-stat-card label="Siap diambil" :value="$statusCounts['siap_diambil']" description="Menunggu diambil pelanggan" />
    </div>

    <x-card class="mt-7 overflow-hidden p-0">
        <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:px-7">
            <div>
                <h2 class="font-semibold text-wash-navy">Daftar antrean</h2>
                <p class="mt-1 text-sm text-slate-500">Pesanan aktif yang dibuat oleh akunmu.</p>
            </div>
            <x-button :href="route('kasir.order.create')" size="small">Order Baru</x-button>
        </div>

        @forelse ($orders as $order)
            <article wire:key="cashier-queue-order-{{ $order->id }}" class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 last:border-b-0 sm:px-7 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('kasir.order.show', $order) }}" class="font-bold text-wash-navy hover:text-wash-blue">{{ $order->order_number }}</a>
                        <x-status-badge :status="$order->status" />
                        <span @class([
                            'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset',
                            'bg-slate-100 text-slate-800 ring-slate-700/10' => $paymentStatuses[$order->id] === 'Belum Bayar',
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
                <x-button :href="route('kasir.order.show', $order)" variant="secondary" size="small" class="shrink-0">Buka Detail</x-button>
            </article>
        @empty
            <div class="grid min-h-64 place-items-center px-5 py-10 text-center">
                <div class="max-w-sm">
                    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-blue-50 text-wash-blue" aria-hidden="true">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.75h16v12.5H4zM8 9.5h8M8 13h5"/><path stroke-linecap="round" d="M7 3.75v4M17 3.75v4"/></svg>
                    </span>
                    <h2 class="mt-4 font-semibold text-wash-navy">Antrean masih kosong</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-500">Pesanan aktif yang kamu buat akan tampil di sini.</p>
                </div>
            </div>
        @endforelse
    </x-card>

    @if ($orders->hasPages())
        <div class="mt-5">{{ $orders->links(data: ['scrollTo' => false]) }}</div>
    @endif
</div>
