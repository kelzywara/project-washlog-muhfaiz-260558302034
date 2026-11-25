<div class="space-y-6">
    <x-card class="p-5 sm:p-6">
        <div class="flex flex-col gap-5">
            <div>
                <h2 class="font-semibold text-wash-navy">Periode laporan</h2>
                <p class="mt-1 text-sm text-slate-500">Tanggal dan batas hari mengikuti waktu Asia/Jakarta (WIB).</p>
            </div>

            <div class="flex flex-wrap gap-2" aria-label="Pilihan periode cepat">
                @foreach ($periodPresets as $preset => $label)
                    <button
                        type="button"
                        wire:click="setPeriod('{{ $preset }}')"
                        @class([
                            'min-h-10 rounded-full border px-4 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue',
                            'border-wash-blue bg-wash-blue text-white' => $period === $preset,
                            'border-slate-200 bg-white text-slate-700 hover:border-blue-300 hover:text-wash-blue' => $period !== $preset,
                        ])
                    >{{ $label }}</button>
                @endforeach
            </div>

            <form wire:submit="applyFilters" class="grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div>
                    <label for="report-start-date" class="mb-1.5 block text-sm font-medium text-slate-700">Dari tanggal</label>
                    <input id="report-start-date" type="date" wire:model="startDate" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 shadow-sm focus:border-wash-blue focus:outline-none focus:ring-2 focus:ring-wash-blue/20">
                    @error('startDate')<p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="report-end-date" class="mb-1.5 block text-sm font-medium text-slate-700">Sampai tanggal</label>
                    <input id="report-end-date" type="date" wire:model="endDate" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800 shadow-sm focus:border-wash-blue focus:outline-none focus:ring-2 focus:ring-wash-blue/20">
                    @error('endDate')<p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>@enderror
                </div>
                <x-button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="applyFilters">Terapkan</x-button>
            </form>
        </div>
    </x-card>

    @if ($report['orderCount'] === 0 && $report['cashReceivedCents'] === 0 && $report['expenseCount'] === 0)
        <x-card class="border border-blue-100 bg-blue-50/70 p-4 text-sm leading-6 text-wash-navy">
            Belum ada order, pembayaran, atau pengeluaran tercatat pada periode {{ $periodLabel }}.
        </x-card>
    @endif

    <section aria-label="Ringkasan keuangan dan order" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Jumlah order"
            :value="number_format($report['orderCount'], 0, ',', '.')"
            description="Order berdasarkan tanggal diterima."
        />
        <x-stat-card
            label="Nilai order tercatat"
            :value="$pricing->formatRupiah($pricing->formatCents($report['orderValueCents']))"
            description="Total order termasuk batal; bukan kas diterima."
        />
        <x-stat-card
            label="Kas diterima"
            :value="$pricing->formatRupiah($pricing->formatCents($report['cashReceivedCents']))"
            description="Pembayaran berhasil aktif berdasarkan tanggal pembayaran."
        />
        <x-stat-card
            label="Sisa tagihan aktif"
            :value="$pricing->formatRupiah($pricing->formatCents($report['outstandingCents']))"
            description="Order periode ini dikurangi pembayaran berhasil hingga saat ini."
        />
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.45fr_0.75fr]">
        <x-card class="min-w-0 p-5 sm:p-6">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <h2 class="font-semibold text-wash-navy">Grafik pemasukan harian</h2>
                    <p class="mt-1 text-sm text-slate-500">Kas dari pembayaran berhasil · {{ $periodLabel }}</p>
                </div>
                <p class="text-sm font-bold text-wash-blue">{{ $pricing->formatRupiah($pricing->formatCents($report['cashReceivedCents'])) }}</p>
            </div>

            @if ($report['cashReceivedCents'] === 0)
                <div class="mt-5 grid min-h-48 place-items-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-5 text-center text-sm text-slate-500">
                    Belum ada pembayaran berhasil pada periode ini.
                </div>
            @else
                @php
                    $maximumDailyCash = max(array_column($report['cashByDay'], 'amountCents'));
                @endphp
                <div class="mt-5 overflow-x-auto rounded-2xl border border-slate-100 bg-slate-50/70 px-4 pt-4">
                    <div role="img" aria-label="Grafik kas diterima per hari untuk {{ $periodLabel }}" class="flex min-w-[48rem] items-end gap-2" style="height: 13rem">
                        @foreach ($report['cashByDay'] as $day)
                            @php
                                $barHeight = $day['amountCents'] > 0 && $maximumDailyCash > 0
                                    ? max(3, (int) round(($day['amountCents'] / $maximumDailyCash) * 100))
                                    : 0;
                            @endphp
                            <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                                <div class="flex w-full flex-1 items-end justify-center rounded-t bg-blue-100/60">
                                    <div
                                        class="w-full max-w-5 rounded-t-md bg-wash-blue transition-[height] duration-200"
                                        data-report-date="{{ $day['date'] }}"
                                        data-amount-cents="{{ $day['amountCents'] }}"
                                        style="height: {{ $barHeight }}%"
                                        title="{{ $day['fullDate'] }}: {{ $pricing->formatRupiah($pricing->formatCents($day['amountCents'])) }}"
                                    ></div>
                                </div>
                                <span class="min-h-4 text-[10px] font-medium text-slate-500">{{ $loop->first || $loop->iteration % 5 === 0 || $loop->last ? $day['label'] : '' }}</span>
                                <span class="sr-only">{{ $day['fullDate'] }}: {{ $pricing->formatRupiah($pricing->formatCents($day['amountCents'])) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Geser grafik ke samping untuk melihat seluruh tanggal.</p>
            @endif
        </x-card>

        <x-card class="p-5 sm:p-6">
            <h2 class="font-semibold text-wash-navy">Status pesanan</h2>
            <p class="mt-1 text-sm text-slate-500">Jumlah order yang diterima pada periode ini.</p>
            <ul class="mt-5 space-y-3">
                @foreach ([
                    'diterima' => ['Diterima', 'bg-blue-500'],
                    'diproses' => ['Diproses', 'bg-amber-500'],
                    'siap_diambil' => ['Siap diambil', 'bg-sky-500'],
                    'selesai' => ['Selesai', 'bg-emerald-500'],
                    'dibatalkan' => ['Dibatalkan', 'bg-rose-500'],
                ] as $status => [$label, $color])
                    <li class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5">
                        <span class="flex min-w-0 items-center gap-2.5 text-sm text-slate-700"><span class="size-2.5 shrink-0 rounded-full {{ $color }}" aria-hidden="true"></span>{{ $label }}</span>
                        <span class="font-semibold tabular-nums text-wash-navy">{{ number_format($report['statusCounts'][$status], 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-card class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-wash-navy">Layanan terlaris</h2>
                    <p class="mt-1 text-sm text-slate-500">Diurutkan dari kuantitas pada order selain dibatalkan.</p>
                </div>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-wash-blue">Maks. 5</span>
            </div>

            @if ($report['bestSellingServices']->isEmpty())
                <p class="mt-5 rounded-xl bg-slate-50 px-4 py-5 text-sm text-slate-500">Belum ada item layanan pada periode ini.</p>
            @else
                <ol class="mt-4 divide-y divide-slate-100">
                    @foreach ($report['bestSellingServices'] as $service)
                        <li class="flex items-center justify-between gap-4 py-3 first:pt-1 last:pb-1">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-semibold text-wash-navy">{{ $service->service_name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $service->unit }}</p>
                            </div>
                            <p class="shrink-0 text-sm font-bold tabular-nums text-wash-blue">
                                {{ rtrim(rtrim(number_format((float) $service->total_quantity, 3, ',', '.'), '0'), ',') }} {{ $service->unit }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-card>

        <x-card class="p-5 sm:p-6">
            <h2 class="font-semibold text-wash-navy">Pengeluaran tercatat</h2>
            <p class="mt-1 text-sm text-slate-500">Dihitung dari tanggal pengeluaran pada periode {{ $periodLabel }}.</p>
            @if ($report['expenseCount'] === 0)
                <p class="mt-5 rounded-xl bg-slate-50 px-4 py-5 text-sm text-slate-500">Belum ada pengeluaran tercatat pada periode ini.</p>
            @else
                <div class="mt-5 flex items-end justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                    <div>
                        <p class="text-sm font-medium text-slate-600">{{ number_format($report['expenseCount'], 0, ',', '.') }} transaksi</p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Hanya pengeluaran yang dicatat di Washlog.</p>
                    </div>
                    <p class="shrink-0 text-lg font-bold tabular-nums text-wash-navy">{{ $pricing->formatRupiah($pricing->formatCents($report['expenseCents'])) }}</p>
                </div>
            @endif
            <p class="mt-4 border-t border-slate-100 pt-3 text-xs leading-5 text-slate-500">Laporan ini tidak menghitung laba akuntansi. Biaya yang belum dicatat tidak tercakup.</p>
        </x-card>
    </div>
</div>
