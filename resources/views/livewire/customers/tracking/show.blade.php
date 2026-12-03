<div>
    <div class="mb-5">
        <x-button :href="route('pelanggan.pesanan')" wire:navigate variant="secondary" size="small">Kembali ke Pesanan</x-button>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <x-card class="p-5 sm:p-7">
            <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-wash-ink">Nomor order</p>
                    <h2 class="mt-1 break-all text-xl font-bold text-wash-navy sm:text-2xl">{{ $order->order_number }}</h2>
                    <p class="mt-2 text-sm text-slate-500">Diterima {{ $dates->formatReceivedAt($order->received_at) }}</p>
                </div>
                <div class="space-y-2 sm:text-right">
                    <x-status-badge :status="$order->status" />
                    <p class="text-sm text-slate-600">Pembayaran {{ $paymentStatus }}</p>
                </div>
            </div>

            <div class="mt-6">
                <h3 class="font-semibold text-wash-navy">Layanan pesanan</h3>
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($order->items as $item)
                        <li wire:key="tracking-item-{{ $item->id }}" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-medium text-slate-700">{{ $item->service_name }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') }} {{ $item->unit }} &middot; {{ $pricing->formatRupiah((string) $item->unit_price) }} per {{ $item->unit }}</p>
                            </div>
                            <p class="text-sm font-semibold text-slate-700">{{ $pricing->formatRupiah((string) $item->line_total) }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="mt-8">
                <h3 class="font-semibold text-wash-navy">Riwayat status</h3>
                <ol class="mt-4 space-y-0">
                    @forelse ($order->statusHistories as $history)
                        <li wire:key="tracking-history-{{ $history->id }}" class="relative flex gap-4 pb-6 last:pb-0">
                            @if (! $loop->last)
                                <span class="absolute left-[0.4375rem] top-3 h-full w-px bg-blue-100" aria-hidden="true"></span>
                            @endif
                            <span class="relative mt-1.5 size-2.5 shrink-0 rounded-full bg-wash-blue ring-4 ring-blue-50" aria-hidden="true"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-badge :status="$history->to_status" />
                                    <time class="text-xs text-slate-500">{{ $dates->formatApplicationTimestamp($history->created_at) }}</time>
                                </div>
                                @if ($history->note)
                                    <p class="mt-2 text-sm leading-5 text-slate-600">{{ $history->note }}</p>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="flex gap-4">
                            <span class="mt-1.5 size-2.5 shrink-0 rounded-full bg-wash-blue ring-4 ring-blue-50" aria-hidden="true"></span>
                            <div>
                                <x-status-badge :status="$order->status" />
                                <p class="mt-2 text-xs text-slate-500">{{ $dates->formatReceivedAt($order->received_at) }}</p>
                                <p class="mt-2 text-sm text-slate-600">Status tercatat pada saat pesanan diterima.</p>
                            </div>
                        </li>
                    @endforelse
                </ol>
            </div>
        </x-card>

        <aside class="h-fit rounded-3xl border border-white/10 bg-wash-navy p-5 text-white shadow-sm shadow-slate-900/5 sm:p-6">
            <p class="text-sm font-medium text-blue-100">Status saat ini</p>
            <div class="mt-2"><x-status-badge :status="$order->status" /></div>
            @if ($order->estimated_completed_at)
                <p class="mt-5 text-sm font-medium text-blue-100">Estimasi selesai</p>
                <p class="mt-1 font-semibold text-white">{{ $dates->formatApplicationTimestamp($order->estimated_completed_at) }}</p>
            @endif
            <div class="mt-5 border-t border-white/15 pt-5">
                <p class="text-sm font-semibold text-wash-gold">Total order</p>
                <p class="mt-1 text-2xl font-bold text-white">{{ $pricing->formatRupiah((string) $order->total_amount) }}</p>
            </div>
        </aside>
    </div>
</div>
