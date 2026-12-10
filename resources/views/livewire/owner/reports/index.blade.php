<div class="space-y-6">
    <x-card class="p-5 sm:p-6">
        <div class="flex flex-col gap-5">
            <div>
                <h2 class="font-semibold text-wash-navy">Periode laporan</h2>
                <p class="mt-1 text-sm text-slate-500">Periode mengikuti WIB. Rentang khusus maksimal 366 hari.</p>
            </div>

            <div class="flex flex-wrap gap-2" aria-label="Pilihan periode cepat">
                @foreach ($periodPresets as $preset => $label)
                    <button
                        type="button"
                        wire:click="setPeriod('{{ $preset }}')"
                        @class([
                            'min-h-10 rounded-full border px-4 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue',
                            'border-wash-blue bg-wash-ink text-white' => $period === $preset,
                            'border-slate-200 bg-white text-slate-700 hover:border-blue-300 hover:text-wash-ink' => $period !== $preset,
                        ])
                    >{{ $label }}</button>
                @endforeach
            </div>

            <form wire:submit="applyFilters" class="grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div>
                    <label for="report-start-date" class="mb-1.5 block text-sm font-medium text-slate-700">Dari tanggal</label>
                    <input id="report-start-date" type="date" wire:model="startDate" aria-invalid="{{ $errors->has('startDate') ? 'true' : 'false' }}" @error('startDate') aria-describedby="report-start-error" @enderror class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800">
                    @error('startDate')<p id="report-start-error" role="alert" class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="report-end-date" class="mb-1.5 block text-sm font-medium text-slate-700">Sampai tanggal</label>
                    <input id="report-end-date" type="date" wire:model="endDate" aria-invalid="{{ $errors->has('endDate') ? 'true' : 'false' }}" @error('endDate') aria-describedby="report-end-error" @enderror class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-800">
                    @error('endDate')<p id="report-end-error" role="alert" class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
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

    @php
        $netCashCents = $report['cashReceivedCents'] - $report['expenseCents'];
    @endphp
    <x-card class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
        <div>
            <h2 class="font-semibold text-wash-navy">Arus kas bersih</h2>
            <p class="mt-1 text-sm text-slate-600">Kas diterima dikurangi pengeluaran tercatat pada periode ini.</p>
        </div>
        <p class="font-bold text-wash-navy">{{ $netCashCents < 0 ? '−' : '' }}{{ $pricing->formatRupiah($pricing->formatCents(abs($netCashCents))) }}</p>
        <x-button :href="route('owner.expenses.index')" wire:navigate variant="secondary" size="small">Kelola pengeluaran</x-button>
    </x-card>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.45fr)_minmax(0,0.75fr)]">
        <x-card class="min-w-0 p-5 sm:p-6">
            @php
                $chartGranularity = $report['cashChartGranularity'];
                $chartTitle = match ($chartGranularity) {
                    'week' => 'Grafik pemasukan mingguan',
                    'month' => 'Grafik pemasukan bulanan',
                    default => 'Grafik pemasukan harian',
                };
                $chartRegionLabel = match ($chartGranularity) {
                    'week' => 'Grafik kas diterima per minggu untuk '.$periodLabel,
                    'month' => 'Grafik kas diterima per bulan untuk '.$periodLabel,
                    default => 'Grafik kas diterima per hari untuk '.$periodLabel,
                };
            @endphp
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <h2 class="font-semibold text-wash-navy">{{ $chartTitle }}</h2>
                    <p class="mt-1 text-sm text-slate-500">Kas dari pembayaran berhasil · {{ $periodLabel }}</p>
                </div>
                <p class="text-sm font-bold text-wash-ink">{{ $pricing->formatRupiah($pricing->formatCents($report['cashReceivedCents'])) }}</p>
            </div>

            @if ($report['cashReceivedCents'] === 0)
                <div class="mt-5 grid min-h-48 place-items-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-5 text-center text-sm text-slate-500">
                    Belum ada pembayaran berhasil pada periode ini.
                </div>
            @else
                @php
                    $chartBars = $report['cashChart'];
                    $barCount = count($chartBars);
                    $maximumCash = max(array_column($chartBars, 'amountCents'));
                    $labelStep = match (true) {
                        $barCount <= 14 => 1,
                        $barCount <= 31 => 5,
                        default => max(2, (int) ceil($barCount / 6)),
                    };
                    $barColumnClass = $chartGranularity === 'day' && $labelStep > 1
                        ? 'min-w-3.5 sm:min-w-4'
                        : 'min-w-9';
                @endphp
                <div class="relative mt-5 max-w-full overflow-x-auto rounded-2xl border border-slate-100 bg-slate-50/70 px-4 pt-4 pb-2" tabindex="0" role="region" aria-label="{{ $chartRegionLabel }}">
                    <div class="flex min-w-full w-max items-end gap-1.5 sm:gap-2" style="height: 13rem">
                        @foreach ($chartBars as $bar)
                            @php
                                $barHeight = $bar['amountCents'] > 0 && $maximumCash > 0
                                    ? max(3, (int) round(($bar['amountCents'] / $maximumCash) * 100))
                                    : 0;
                                $showLabel = $loop->first
                                    || $loop->last
                                    || ($loop->iteration % $labelStep === 0 && ($barCount - $loop->iteration) >= max(1, intdiv($labelStep, 2)));
                            @endphp
                            <div class="flex h-full {{ $barColumnClass }} flex-1 flex-col items-center justify-end gap-2">
                                <div class="flex w-full flex-1 items-end justify-center rounded-t bg-blue-100/60">
                                    <div
                                        class="w-full max-w-5 rounded-t-md bg-wash-blue transition-[height] duration-200"
                                        data-report-date="{{ $bar['date'] }}"
                                        data-amount-cents="{{ $bar['amountCents'] }}"
                                        style="height: {{ $barHeight }}%"
                                        title="{{ $bar['fullDate'] }}: {{ $pricing->formatRupiah($pricing->formatCents($bar['amountCents'])) }}"
                                    ></div>
                                </div>
                                <span class="min-h-4 whitespace-nowrap text-[10px] font-medium text-slate-500">{{ $showLabel ? $bar['label'] : '' }}</span>
                                <span class="sr-only">{{ $bar['fullDate'] }}: {{ $pricing->formatRupiah($pricing->formatCents($bar['amountCents'])) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Geser grafik ke samping bila rentang tanggal melebihi lebar layar.</p>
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
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-wash-ink">Maks. 5</span>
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
                            <p class="shrink-0 text-sm font-bold tabular-nums text-wash-ink">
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
