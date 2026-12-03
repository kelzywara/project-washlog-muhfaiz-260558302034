<div>
    @if ($orders->isEmpty())
        <x-card class="grid min-h-64 place-items-center px-6 py-10 text-center">
            <div class="max-w-md">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-amber-50 text-amber-700" aria-hidden="true">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="8.25"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5v4.75l3.25 2"/></svg>
                </span>
                <h2 class="mt-4 font-semibold text-wash-navy">Belum ada pesanan terhubung</h2>
                <p class="mt-2 text-sm leading-6 text-slate-500">Pesanan akan muncul di sini jika profil pelanggan Washlog sudah terhubung dengan akunmu.</p>
            </div>
        </x-card>
    @else
        <div class="grid grid-cols-1 gap-4">
            @foreach ($orders as $order)
                <x-card wire:key="customer-tracking-order-{{ $order->id }}" class="overflow-hidden p-0">
                    <div class="flex flex-col gap-4 border-b border-slate-100 bg-blue-50/50 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-wash-ink">Nomor order</p>
                            <h2 class="mt-1 break-all text-lg font-bold text-wash-navy">{{ $order->order_number }}</h2>
                            <p class="mt-1 text-sm text-slate-500">Diterima {{ app(\App\Services\OrderDateFormatter::class)->formatReceivedAt($order->received_at) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-status-badge :status="$order->status" />
                            <x-button :href="route('pelanggan.pesanan.show', $order)" wire:navigate variant="secondary" size="small">Lihat Tracking</x-button>
                        </div>
                    </div>
                    <div class="grid gap-5 px-5 py-5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end sm:px-7">
                        <div>
                            <p class="text-sm font-semibold text-slate-700">Layanan</p>
                            <ul class="mt-2 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600">
                                @foreach ($order->items as $item)
                                    <li>{{ $item->service_name }} &middot; {{ rtrim(rtrim((string) $item->quantity, '0'), '.') }} {{ $item->unit }}</li>
                                @endforeach
                            </ul>
                            @if ($order->estimated_completed_at)
                                <p class="mt-3 text-sm text-slate-500">Estimasi selesai {{ app(\App\Services\OrderDateFormatter::class)->formatApplicationTimestamp($order->estimated_completed_at) }}</p>
                            @endif
                        </div>
                        <div class="sm:text-right">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total order</p>
                            <p class="mt-1 text-lg font-bold text-wash-navy">{{ app(\App\Services\OrderPricing::class)->formatRupiah((string) $order->total_amount) }}</p>
                        </div>
                    </div>
                </x-card>
            @endforeach
        </div>
        @if ($orders->hasPages())
            <div class="mt-5">{{ $orders->links(data: ['scrollTo' => false]) }}</div>
        @endif
    @endif
</div>
