<div class="receipt-screen mx-auto w-full max-w-[420px]">
    <div class="receipt-screen-only mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('kasir.order.show', $order) }}" class="inline-flex min-h-11 items-center rounded-full border border-blue-200 bg-white px-4 text-sm font-semibold text-wash-ink transition hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue">Kembali</a>
        <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center rounded-full bg-wash-ink px-5 text-sm font-bold text-white transition hover:bg-wash-deep focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-gold">Cetak Nota</button>
    </div>

    @php
        $receiptPaymentStatus = match ($paymentSummary['paymentStatus']) {
            'Dibayar sebagian' => 'Bayar Sebagian',
            'Belum dibayar' => 'Belum Bayar',
            default => $paymentSummary['paymentStatus'],
        };
        $paymentStatusClasses = match ($receiptPaymentStatus) {
            'Lunas' => 'border-emerald-300 bg-emerald-50 text-emerald-900',
            'Bayar Sebagian' => 'border-amber-300 bg-amber-50 text-amber-950',
            default => 'border-slate-300 bg-slate-50 text-slate-800',
        };
    @endphp

    <article class="receipt-paper overflow-hidden rounded-[1.65rem] border border-blue-100 bg-white px-5 py-6 shadow-[0_24px_65px_-35px_rgba(16,27,66,0.55)] sm:px-7 sm:py-7">
        <header class="border-b border-dashed border-blue-200 pb-5 text-center">
            <p class="text-[1.7rem] font-extrabold leading-none tracking-[-0.055em] text-wash-navy">WASHLOG<span class="text-wash-ink">.</span></p>
            <p class="mt-1.5 text-xs font-medium tracking-wide text-slate-500">Laundry Management</p>
            <h1 class="mt-5 inline-flex rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[0.65rem] font-bold uppercase tracking-[0.16em] text-wash-ink">Nota Pembayaran</h1>
            <p class="receipt-order-number mt-3 text-sm font-bold leading-5 text-wash-navy">{{ $order->order_number }}</p>
            <p class="mt-1.5 text-xs leading-5 text-slate-600">{{ $dates->formatReceivedAt($order->received_at) }} WIB</p>
        </header>

        <section class="grid gap-4 border-b border-dashed border-blue-200 py-5 sm:grid-cols-[1fr_auto] sm:items-center">
            <div class="min-w-0">
                <p class="text-[0.65rem] font-bold uppercase tracking-[0.14em] text-slate-500">Pelanggan</p>
                <p class="mt-1 break-words text-base font-bold leading-5 text-wash-navy">{{ $order->customer->name }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-[0.65rem] font-bold uppercase tracking-[0.14em] text-slate-500">Status cucian</p>
                <p class="mt-1 text-sm font-semibold text-wash-ink">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</p>
            </div>
        </section>

        <section class="border-b border-dashed border-blue-200 py-5">
            <h2 class="text-xs font-extrabold uppercase tracking-[0.14em] text-wash-navy">Rincian layanan</h2>
            <ol class="mt-2 divide-y divide-dashed divide-blue-100">
                @foreach ($order->items as $item)
                    <li wire:key="receipt-item-{{ $item->id }}" class="receipt-line-item py-3.5">
                        <div class="flex min-w-0 items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-bold leading-5 text-wash-navy">{{ $item->service_name }}</p>
                                <p class="mt-1 text-xs leading-5 text-slate-600">
                                    {{ rtrim(rtrim((string) $item->quantity, '0'), '.') }} {{ $item->unit }}
                                    <span aria-hidden="true">&times;</span>
                                    {{ $pricing->formatRupiah((string) $item->unit_price) }}
                                </p>
                            </div>
                            <p class="shrink-0 pt-0.5 text-sm font-bold tabular-nums text-wash-navy">{{ $pricing->formatRupiah((string) $item->line_total) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="py-5">
            <h2 class="sr-only">Ringkasan pembayaran</h2>
            <dl class="space-y-2.5 text-sm tabular-nums">
                <div class="flex items-baseline justify-between gap-4"><dt class="text-slate-600">Subtotal</dt><dd class="font-semibold text-slate-800">{{ $pricing->formatRupiah((string) $order->subtotal) }}</dd></div>
                <div class="flex items-baseline justify-between gap-4"><dt class="text-slate-600">Diskon</dt><dd class="font-semibold text-slate-800">− {{ $pricing->formatRupiah((string) $order->discount_amount) }}</dd></div>
                <div class="receipt-total-row mt-4 flex items-baseline justify-between gap-4 rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-3">
                    <dt class="font-extrabold text-wash-navy">{{ $order->status === 'dibatalkan' ? 'Total order tercatat' : 'Total tagihan' }}</dt>
                    <dd class="text-base font-extrabold text-wash-ink">{{ $pricing->formatRupiah((string) $order->total_amount) }}</dd>
                </div>
                <div class="flex items-baseline justify-between gap-4 pt-1"><dt class="text-slate-600">Sudah dibayar</dt><dd class="font-semibold text-slate-800">{{ $pricing->formatRupiah($pricing->formatCents($paymentSummary['paidCents'])) }}</dd></div>
                <div class="flex items-baseline justify-between gap-4"><dt class="font-semibold text-slate-700">Sisa tagihan</dt><dd class="font-bold text-wash-navy">{{ $pricing->formatRupiah($pricing->formatCents($paymentSummary['remainingCents'])) }}</dd></div>
            </dl>
            <p class="mt-3 inline-flex min-h-9 items-center rounded-full border px-3.5 py-1.5 text-xs font-bold {{ $paymentStatusClasses }}">Status pembayaran: {{ $receiptPaymentStatus }}</p>
        </section>

        <section class="border-t border-dashed border-blue-200 py-5">
            <h2 class="text-xs font-extrabold uppercase tracking-[0.14em] text-wash-navy">Pembayaran tercatat</h2>
            @if ($paymentSummary['payments']->isEmpty())
                <p class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs leading-5 text-slate-700">Belum ada pembayaran tercatat.</p>
            @else
                <ul class="mt-2 divide-y divide-dashed divide-blue-100">
                    @foreach ($paymentSummary['payments'] as $payment)
                        <li wire:key="receipt-payment-{{ $payment->id }}" class="receipt-payment-row flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1.5 py-3 text-xs">
                            <span class="min-w-0 text-slate-700">{{ $paymentManager->methodLabel($payment->method) }} <span aria-hidden="true">·</span> {{ $paymentManager->statusLabel($payment) }}<span class="mt-1 block text-[0.7rem] text-slate-500">{{ $dates->formatApplicationTimestamp($payment->paid_at ?? $payment->created_at) }} WIB</span></span>
                            <span class="shrink-0 font-bold tabular-nums text-wash-navy">{{ $pricing->formatRupiah((string) $payment->amount) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <footer class="border-t border-dashed border-blue-200 pt-4 text-center">
            <p class="text-xs font-bold tracking-wide text-wash-navy">Terima kasih telah menggunakan Washlog.</p>
            <p class="mt-1 text-[0.7rem] leading-5 text-slate-600">Nota ini mencatat transaksi yang tersimpan di sistem.</p>
        </footer>
    </article>
</div>
