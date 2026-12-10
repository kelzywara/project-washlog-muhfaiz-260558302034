<div>
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <x-card class="overflow-hidden p-0">
            <div class="border-b border-slate-100 bg-blue-50/70 px-5 py-5 sm:px-7">
                <p class="text-xs font-bold uppercase tracking-[0.15em] text-wash-ink">Nomor order</p>
                <p class="mt-1 break-all text-2xl font-bold tracking-tight text-wash-navy sm:text-3xl">{{ $order->order_number }}</p>
            </div>
            <div class="grid gap-5 px-5 py-5 sm:grid-cols-2 sm:px-7">
                <div><p class="text-sm text-slate-500">Pelanggan</p><p class="mt-1 font-semibold text-wash-navy">{{ $order->customer->user?->name ?? $order->customer->name }}</p><p class="mt-1 text-sm text-slate-600">{{ $order->customer->user?->phone ?? $order->customer->phone ?: 'Tanpa nomor HP' }}</p></div>
                <div><p class="text-sm text-slate-500">Tanggal diterima</p><p class="mt-1 font-semibold text-slate-800">{{ app(\App\Services\OrderDateFormatter::class)->formatReceivedAt($order->received_at) }}</p><p class="mt-1 text-sm text-slate-600">Status: {{ ucfirst(str_replace('_', ' ', $order->status)) }}</p></div>
            </div>
            <div class="overflow-x-auto border-t border-slate-100" tabindex="0" role="region" aria-label="Area gulir tabel layanan pesanan">
                <table class="w-full min-w-[36rem] table-fixed text-left text-sm sm:min-w-0">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="w-[38%] px-5 py-3 sm:px-7">Layanan</th><th class="w-[16%] px-2 py-3 sm:px-4">Kuantitas</th><th class="w-[21%] px-2 py-3 sm:px-4">Tarif</th><th class="w-[25%] px-3 py-3 text-right sm:px-7">Jumlah</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <tr><td class="break-words px-5 py-4 font-semibold text-slate-800 sm:px-7">{{ $item->service_name }}<span class="mt-1 block text-xs font-normal text-slate-500">{{ $item->unit }}</span></td><td class="break-words px-2 py-4 text-slate-700 sm:px-4">{{ rtrim(rtrim($item->quantity, '0'), '.') }}</td><td class="break-words px-2 py-4 text-slate-700 sm:px-4">{{ app(\App\Services\OrderPricing::class)->formatRupiah((string) $item->unit_price) }}</td><td class="break-words px-3 py-4 text-right font-semibold text-slate-800 sm:px-7">{{ app(\App\Services\OrderPricing::class)->formatRupiah((string) $item->line_total) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-5 sm:px-7">
                <h2 class="font-semibold text-wash-navy">Riwayat status</h2>
                <ol class="mt-4 space-y-0">
                    @forelse ($order->statusHistories as $history)
                        <li class="relative flex gap-4 pb-5 last:pb-0">
                            @if (! $loop->last)<span class="absolute left-[0.4375rem] top-3 h-full w-px bg-blue-100" aria-hidden="true"></span>@endif
                            <span class="relative mt-1.5 size-2.5 shrink-0 rounded-full bg-wash-blue ring-4 ring-blue-50" aria-hidden="true"></span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2"><x-status-badge :status="$history->to_status" /><time class="text-xs text-slate-500">{{ app(\App\Services\OrderDateFormatter::class)->formatApplicationTimestamp($history->created_at) }}</time></div>
                                @if ($history->note)<p class="mt-2 text-sm text-slate-600">{{ $history->note }}</p>@endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada riwayat status.</li>
                    @endforelse
                </ol>
            </div>
            @if ($order->notes)<div class="border-t border-slate-100 px-5 py-4 sm:px-7"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan</p><p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $order->notes }}</p></div>@endif
        </x-card>

        <aside class="h-fit rounded-3xl border border-white/10 bg-wash-navy p-5 text-white shadow-sm shadow-slate-900/5 sm:p-6">
            <p class="text-sm font-medium text-blue-100">Subtotal</p><p class="mt-1 text-xl font-semibold text-white">{{ app(\App\Services\OrderPricing::class)->formatRupiah((string) $order->subtotal) }}</p>
            <p class="mt-4 text-sm font-medium text-blue-100">Diskon</p><p class="mt-1 text-lg font-semibold text-white">{{ app(\App\Services\OrderPricing::class)->formatRupiah((string) $order->discount_amount) }}</p>
            <div class="mt-5 border-t border-white/15 pt-5"><p class="text-sm font-semibold text-wash-gold">Total order</p><p class="mt-1 text-3xl font-bold tracking-tight text-white">{{ app(\App\Services\OrderPricing::class)->formatRupiah((string) $order->total_amount) }}</p></div>
            <div class="mt-6 border-t border-white/15 pt-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-white">Pembayaran</h2>
                    <span class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-wash-gold">{{ $paymentSummary['paymentStatus'] }}</span>
                </div>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-blue-100">Sudah dibayar</dt><dd class="font-semibold">{{ $pricing->formatRupiah($pricing->formatCents($paymentSummary['paidCents'])) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-blue-100">Sisa tagihan</dt><dd class="font-semibold">{{ $pricing->formatRupiah($pricing->formatCents($paymentSummary['remainingCents'])) }}</dd></div>
                </dl>

                @if ($order->status === 'dibatalkan')
                    <p class="mt-4 rounded-xl bg-white/10 px-3 py-3 text-sm text-blue-100">Order dibatalkan. Pembayaran baru tidak dapat dicatat.</p>
                @elseif ($paymentSummary['remainingCents'] > 0)
                    <form wire:submit="recordPayment" class="mt-5 space-y-3 border-t border-white/15 pt-5">
                        <label for="payment-amount-{{ $order->id }}" class="block text-xs font-semibold text-blue-100">Nominal yang dibayarkan</label>
                        <input id="payment-amount-{{ $order->id }}" wire:model="paymentAmount" type="number" min="0.01" max="9999999999.99" step="0.01" inputmode="decimal" required aria-invalid="{{ $errors->has('paymentAmount') ? 'true' : 'false' }}" @error('paymentAmount') aria-describedby="payment-amount-error" @enderror class="min-h-11 w-full rounded-xl border border-white/20 bg-white px-3 text-sm text-slate-900 focus:border-wash-gold focus:outline-none focus:ring-2 focus:ring-wash-gold/30" placeholder="Contoh: 50000">
                        @error('paymentAmount')<p id="payment-amount-error" class="text-sm text-rose-200" role="alert">{{ $message }}</p>@enderror

                        <label for="payment-method-{{ $order->id }}" class="block text-xs font-semibold text-blue-100">Metode pembayaran</label>
                        <select id="payment-method-{{ $order->id }}" wire:model="paymentMethod" required class="min-h-11 w-full rounded-xl border border-white/20 bg-white px-3 text-sm text-slate-900 focus:border-wash-gold focus:outline-none focus:ring-2 focus:ring-wash-gold/30">
                            @foreach ($paymentMethods as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('paymentMethod')<p class="text-sm text-rose-200" role="alert">{{ $message }}</p>@enderror

                        <label for="payment-reference-{{ $order->id }}" class="block text-xs font-semibold text-blue-100">Nomor referensi <span class="font-normal">(opsional)</span></label>
                        <input id="payment-reference-{{ $order->id }}" wire:model="paymentReference" type="text" maxlength="100" class="min-h-11 w-full rounded-xl border border-white/20 bg-white px-3 text-sm text-slate-900 focus:border-wash-gold focus:outline-none focus:ring-2 focus:ring-wash-gold/30">
                        @error('paymentReference')<p class="text-sm text-rose-200" role="alert">{{ $message }}</p>@enderror
                        <label for="payment-notes-{{ $order->id }}" class="block text-xs font-semibold text-blue-100">Catatan <span class="font-normal">(opsional)</span></label>
                        <textarea id="payment-notes-{{ $order->id }}" wire:model="paymentNotes" rows="2" maxlength="5000" class="w-full rounded-xl border border-white/20 bg-white px-3 py-2 text-sm text-slate-900 focus:border-wash-gold focus:outline-none focus:ring-2 focus:ring-wash-gold/30"></textarea>
                        @error('paymentNotes')<p class="text-sm text-rose-200" role="alert">{{ $message }}</p>@enderror

                        <p class="text-xs leading-5 text-blue-100">Nominal ini dicatat sebagai pembayaran yang telah dikonfirmasi. Untuk tunai, masukkan jumlah yang diterapkan ke tagihan; kembalian tidak dihitung atau dicatat.</p>
                        <button type="submit" wire:loading.attr="disabled" wire:target="recordPayment" class="inline-flex min-h-11 w-full items-center justify-center rounded-full bg-wash-gold px-4 text-sm font-bold text-wash-navy transition hover:bg-amber-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white disabled:cursor-not-allowed disabled:opacity-60">Simpan Pembayaran</button>
                    </form>
                @elseif ($paymentSummary['totalCents'] === 0)
                    <p class="mt-4 rounded-xl bg-white/10 px-3 py-3 text-sm text-blue-100">Tidak ada tagihan untuk order ini.</p>
                @else
                    <p class="mt-4 rounded-xl bg-emerald-400/15 px-3 py-3 text-sm font-medium text-emerald-100">Tagihan sudah lunas.</p>
                @endif

                <div class="mt-5 border-t border-white/15 pt-5">
                    <h3 class="text-sm font-semibold text-white">Riwayat pembayaran</h3>
                    @if ($paymentSummary['payments']->isEmpty())
                        <p class="mt-3 text-sm text-blue-100">Belum ada pembayaran tercatat.</p>
                    @else
                        <ul class="mt-3 space-y-3">
                            @foreach ($paymentSummary['payments'] as $payment)
                                <li wire:key="order-payment-{{ $payment->id }}" class="rounded-xl bg-white/10 px-3 py-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="font-semibold text-white">{{ $paymentManager->methodLabel($payment->method) }} · {{ $paymentManager->statusLabel($payment) }}</p>
                                            <p class="mt-1 text-xs text-blue-100">{{ app(\App\Services\OrderDateFormatter::class)->formatApplicationTimestamp($payment->paid_at ?? $payment->created_at) }}</p>
                                            @if ($payment->reference_number)<p class="mt-1 break-all text-xs text-blue-100">Referensi: {{ $payment->reference_number }}</p>@endif
                                        </div>
                                        <p class="shrink-0 font-semibold text-white">{{ $pricing->formatRupiah((string) $payment->amount) }}</p>
                                    </div>
                                    @if ($payment->notes)
                                        <p class="mt-1.5 break-words text-xs text-blue-100">{{ $payment->notes }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <x-button :href="route('kasir.order.receipt', $order)" variant="light" class="mt-5 w-full">Lihat / Cetak Nota</x-button>
            </div>
            <div class="mt-6 border-t border-white/15 pt-5">
                <p class="text-sm font-semibold text-white">Status saat ini</p>
                <div class="mt-2"><x-status-badge :status="$order->status" /></div>
                @if ($availableStatusTransitions !== [])
                    <form class="mt-4 space-y-3" data-order-status-form>
                        <label for="order-status-{{ $order->id }}" class="block text-xs font-semibold text-blue-100">Perbarui ke</label>
                        <select id="order-status-{{ $order->id }}" name="status" required class="min-h-11 w-full rounded-xl border border-white/20 bg-white px-3 text-sm font-medium text-slate-800 focus:border-wash-gold focus:outline-none focus:ring-2 focus:ring-wash-gold/30">
                            @foreach ($availableStatusTransitions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <label for="order-status-note-{{ $order->id }}" class="block text-xs font-semibold text-blue-100">Catatan (opsional)</label>
                        <textarea id="order-status-note-{{ $order->id }}" name="note" wire:model="statusNote" rows="2" maxlength="500" class="w-full rounded-xl border border-white/20 bg-white px-3 py-2 text-sm text-slate-800 focus:border-wash-gold focus:outline-none focus:ring-2 focus:ring-wash-gold/30" placeholder="Catatan perubahan status"></textarea>
                        @error('status')<p class="text-sm text-rose-200" role="alert">{{ $message }}</p>@enderror
                        @error('note')<p class="text-sm text-rose-200" role="alert">{{ $message }}</p>@enderror
                        <button
                            type="button"
                            data-swal-livewire-action="updateOrderStatus"
                            data-swal-confirm-when="dibatalkan"
                            data-swal-title="Konfirmasi pembatalan"
                            data-swal-confirm="Batalkan pesanan {{ $order->order_number }}? Perubahan ini tidak dapat dibatalkan."
                            data-swal-confirm-button="Ya, batalkan"
                            data-swal-cancel-button="Batal"
                            data-swal-danger="true"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-full bg-wash-gold px-4 text-sm font-bold text-wash-navy transition hover:bg-amber-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                        >Simpan Status</button>
                    </form>
                @else
                    <p class="mt-3 text-sm leading-5 text-blue-100">Status pesanan ini sudah final.</p>
                @endif
            </div>
            @if ($canEdit)
                <x-button :href="route('kasir.order.edit', $order)" variant="light" class="mt-6 w-full">Edit Pesanan</x-button>
            @else
                <p class="mt-6 rounded-xl bg-white/10 px-4 py-3 text-sm leading-5 text-blue-100">{{ $editRestriction }}</p>
            @endif
            <x-button :href="route('kasir.order.create')" class="mt-6 w-full">Buat Order Berikutnya</x-button>
        </aside>
    </div>
</div>
