<div class="space-y-6">
    @php
        $maximumChartCount = max(
            1,
            max(array_column($forecast['historical'], 'count') ?: [0]),
            max(array_column($forecast['forecast'], 'count') ?: [0]),
        );
    @endphp

    <section aria-label="Pilih mode prediksi" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="font-semibold text-wash-navy">Mode prediksi</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih sumber data untuk hasil di bawah.</p>
        </div>
        <div class="inline-flex w-full rounded-xl border border-slate-200 bg-white p-1 sm:w-auto" role="group" aria-label="Mode prediksi">
            <button type="button" wire:click="selectMode('operational')" aria-pressed="{{ $mode === 'operational' ? 'true' : 'false' }}" class="min-h-10 flex-1 rounded-lg px-4 text-sm font-semibold transition sm:flex-none {{ $mode === 'operational' ? 'bg-wash-ink text-white' : 'text-slate-600 hover:bg-slate-50' }}">Operasional</button>
            <button type="button" wire:click="selectMode('demo')" aria-pressed="{{ $mode === 'demo' ? 'true' : 'false' }}" class="min-h-10 flex-1 rounded-lg px-4 text-sm font-semibold transition sm:flex-none {{ $mode === 'demo' ? 'bg-wash-ink text-white' : 'text-slate-600 hover:bg-slate-50' }}">Demo AI</button>
        </div>
    </section>

    <x-card class="overflow-hidden border border-blue-100 bg-wash-soft p-5 sm:p-7">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
            <div class="max-w-3xl">
                <div class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold {{ $forecast['mode'] === 'machine_learning' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900' }}">
                    <span class="size-2 rounded-full {{ $forecast['mode'] === 'machine_learning' ? 'bg-emerald-500' : 'bg-amber-500' }}" aria-hidden="true"></span>
                    {{ $mode === 'demo' ? 'SIMULASI — BUKAN DATA TRANSAKSI ASLI' : ($forecast['mode'] === 'machine_learning' ? 'Prediksi Machine Learning' : 'Estimasi statistik') }}
                </div>
                <h2 class="mt-4 text-lg font-semibold text-wash-navy">Prediksi Order Berbasis AI</h2>
                @if ($mode === 'demo')
                    <p class="mt-2 text-sm leading-6 text-amber-950">{{ $forecast['historyDayCount'] }} hari data sintetis deterministik digunakan khusus untuk demonstrasi. Hasil dan MAE hanya menjelaskan perilaku model pada simulasi, bukan akurasi bisnis Washlog.</p>
                @elseif ($forecast['mode'] === 'machine_learning')
                    <p class="mt-2 text-sm leading-6 text-slate-600">Model dilatih dari order nyata yang diterima sampai kemarin. Order dibatalkan dan hari ini yang belum lengkap tidak dimasukkan ke histori.</p>
                @else
                    <p class="mt-2 text-sm leading-6 text-amber-950">Data historis belum cukup untuk prediksi AI yang andal. Angka di bawah adalah estimasi statistik dan bukan prediksi AI.</p>
                    @if ($forecast['fallbackReason'])
                        <p class="mt-1 text-xs leading-5 text-slate-600">{{ $forecast['fallbackReason'] }}</p>
                    @endif
                @endif
            </div>
            <div class="shrink-0 rounded-2xl bg-wash-ink px-4 py-3 text-white">
                <p class="text-xs font-semibold uppercase tracking-wide text-blue-100">Total 7 hari</p>
                <p class="mt-1 text-3xl font-bold tabular-nums">{{ number_format($forecast['forecastTotal'], 0, ',', '.') }} <span class="text-base font-semibold">order</span></p>
            </div>
        </div>
    </x-card>

    <section aria-label="Ringkasan prediksi order" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Order diperkirakan"
            :value="number_format($forecast['forecastTotal'], 0, ',', '.')"
            description="Jumlah selama tujuh hari mendatang."
        />
        <x-stat-card
            :label="$mode === 'demo' ? 'Order simulasi' : 'Order dalam histori'"
            :value="number_format($forecast['historyOrderCount'], 0, ',', '.')"
            :description="$mode === 'demo' ? 'Jumlah hitungan sintetis pada fixture demo.' : 'Order non-batal dalam rentang histori.'"
        />
        <x-stat-card
            label="Hari kalender histori"
            :value="number_format($forecast['historyDayCount'], 0, ',', '.')"
            description="Hari penuh sejak order non-batal pertama."
        />
        <x-stat-card
            label="Terakhir dihitung"
            :value="$forecast['lastCalculatedAt']"
            description="Hasil disimpan sementara dan diperbarui saat histori berubah."
        />
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.35fr_0.85fr]">
        <x-card class="min-w-0 p-5 sm:p-6">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <h2 class="font-semibold text-wash-navy">{{ $mode === 'demo' ? 'Historis simulasi dan perkiraan per hari' : 'Aktual dan perkiraan per hari' }}</h2>
                    <p class="mt-1 text-sm text-slate-500">Sumber: {{ $forecast['source'] }} · {{ $forecast['historyStartDate'] ?? 'Belum ada histori' }} sampai tujuh hari ke depan · WIB</p>
                </div>
                <div class="flex flex-wrap gap-x-4 gap-y-2 text-xs font-medium text-slate-600">
                    <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-sm bg-wash-blue"></span>{{ $mode === 'demo' ? 'Simulasi historis' : 'Aktual' }}</span>
                    <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-sm bg-wash-gold"></span>{{ $forecast['mode'] === 'machine_learning' ? 'Prediksi ML' : 'Estimasi statistik' }}</span>
                </div>
            </div>

            @if ($forecast['historical'] === [])
                <div class="mt-5 grid min-h-40 place-items-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-5 text-center text-sm text-slate-500">
                    Belum ada order non-batal yang dapat ditampilkan sebagai data historis.
                </div>
            @endif
            <div class="mt-5 overflow-x-auto rounded-2xl border border-slate-100 bg-slate-50/70 px-4 pt-4" tabindex="0" role="region" aria-label="Area gulir grafik prediksi">
                <div role="img" aria-label="Grafik jumlah order aktual dan perkiraan tujuh hari" class="flex min-w-[48rem] items-end gap-2" style="height: 14rem">
                    @foreach ($forecast['historical'] as $point)
                        @php
                            $barHeight = $point['count'] > 0 ? max(3, (int) round(($point['count'] / $maximumChartCount) * 100)) : 0;
                        @endphp
                        <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                            <span class="text-[10px] font-semibold text-slate-600">{{ $point['count'] }}</span>
                            <div class="flex w-full flex-1 items-end justify-center rounded-t bg-blue-100/60">
                                <div class="w-full max-w-5 rounded-t-md bg-wash-blue" data-forecast-kind="aktual" data-forecast-date="{{ $point['date'] }}" data-forecast-count="{{ $point['count'] }}" style="height: {{ $barHeight }}%" title="Aktual {{ $point['label'] }}: {{ $point['count'] }} order"></div>
                            </div>
                            <span class="text-[10px] font-medium text-slate-500">{{ $point['label'] }}</span>
                        </div>
                    @endforeach

                    @foreach ($forecast['forecast'] as $point)
                        @php
                            $barHeight = $point['count'] > 0 ? max(3, (int) round(($point['count'] / $maximumChartCount) * 100)) : 0;
                        @endphp
                        <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                            <span class="text-[10px] font-semibold text-slate-600">{{ $point['count'] }}</span>
                            <div class="flex w-full flex-1 items-end justify-center rounded-t bg-amber-100/70">
                                <div class="w-full max-w-5 rounded-t-md bg-wash-gold" data-forecast-kind="{{ $forecast['mode'] }}" data-forecast-date="{{ $point['date'] }}" data-forecast-count="{{ $point['count'] }}" style="height: {{ $barHeight }}%" title="{{ $forecast['mode'] === 'machine_learning' ? 'Prediksi' : 'Estimasi statistik' }} {{ $point['label'] }}: {{ $point['count'] }} order"></div>
                            </div>
                            <span class="text-[10px] font-medium text-slate-500">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-500">Geser grafik ke samping untuk melihat semua tanggal. Angka adalah jumlah order utuh.</p>
        </x-card>

        <x-card class="p-5 sm:p-6">
            <h2 class="font-semibold text-wash-navy">Perkiraan 7 hari</h2>
            <p class="mt-1 text-sm text-slate-500">Setiap angka menunjukkan order untuk satu hari.</p>
            <ol class="mt-4 divide-y divide-slate-100">
                @foreach ($forecast['forecast'] as $point)
                    <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                        <span class="text-sm font-medium text-slate-700">{{ \Carbon\CarbonImmutable::parse($point['date'], 'Asia/Jakarta')->locale('id')->translatedFormat('l, d F') }}</span>
                        <span class="rounded-full bg-blue-50 px-3 py-1 text-sm font-bold tabular-nums text-wash-ink">{{ number_format($point['count'], 0, ',', '.') }} order</span>
                    </li>
                @endforeach
            </ol>
        </x-card>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-card class="p-5 sm:p-6">
            <h2 class="font-semibold text-wash-navy">Metode dan evaluasi</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex flex-col gap-1 border-b border-slate-100 pb-3 sm:flex-row sm:justify-between sm:gap-4">
                    <dt class="text-slate-500">Metode yang ditampilkan</dt>
                    <dd class="font-medium text-slate-800 sm:text-right">{{ $forecast['method'] }}</dd>
                </div>
                @if ($forecast['mode'] === 'machine_learning')
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Sampel pelatihan akhir</dt><dd class="font-semibold text-slate-800">{{ number_format($forecast['trainingSamples'], 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Sampel evaluasi kronologis</dt><dd class="font-semibold text-slate-800">{{ number_format($forecast['evaluationSamples'], 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">MAE model (holdout)</dt><dd class="font-semibold text-slate-800">{{ number_format($forecast['modelMae'], 2, ',', '.') }} order/hari</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">MAE baseline 7 hari (holdout)</dt><dd class="font-semibold text-slate-800">{{ number_format($forecast['baselineMae'], 2, ',', '.') }} order/hari</dd></div>
                @endif
            </dl>
            <div class="mt-3 space-y-2">
                @if ($forecast['mode'] === 'machine_learning')
                    <p class="rounded-xl bg-blue-50 px-3 py-2.5 text-xs leading-5 text-blue-950">Data sebelum {{ $forecast['evaluationStartDate'] }} digunakan untuk pelatihan. Rentang setelahnya digunakan untuk pengujian. MAE adalah rata-rata selisih absolut pada sampel evaluasi.</p>
                    @if ($forecast['modelMae'] > $forecast['baselineMae'])
                        <p class="rounded-xl bg-amber-50 px-3 py-2.5 text-xs leading-5 text-amber-950">Pada rentang evaluasi ini, MAE model lebih tinggi daripada baseline. Gunakan hasil sebagai referensi dan tinjau kembali setelah histori bertambah.</p>
                    @endif
                @else
                    <p class="rounded-xl bg-amber-50 px-3 py-2.5 text-xs leading-5 text-amber-950">MAE model tidak ditampilkan karena sampel untuk pelatihan dan evaluasi belum memenuhi batas minimum.</p>
                @endif
            </div>
        </x-card>

        <x-card class="p-5 sm:p-6">
            <h2 class="font-semibold text-wash-navy">Batasan perkiraan</h2>
            <ul class="mt-4 space-y-3 text-sm leading-6 text-slate-600">
                <li>{{ $mode === 'demo' ? 'Dataset demo berisi 180 hari hitungan sintetis tetap dengan variasi mingguan dan perubahan tingkat permintaan; tidak dibuat sebagai transaksi database.' : 'Histori menggunakan order berstatus selain dibatalkan, dikelompokkan menurut tanggal diterima di Asia/Jakarta.' }}</li>
                <li>Model Ridge mempelajari tren waktu, pola hari dalam minggu, dan jumlah order tujuh hari sebelumnya; regularisasi L2 membatasi besarnya parameter.</li>
                @if ($mode === 'demo')
                    <li>Model dilatih ulang pada fixture simulasi setiap kali hasil tidak tersedia di cache. Delapan puluh persen awal dipakai untuk pelatihan, dua puluh persen akhir untuk evaluasi kronologis tanpa mengacak waktu.</li>
                    <li>MAE simulasi tidak dapat digunakan untuk menyimpulkan akurasi pada order nyata. Mode ini hanya sarana demonstrasi proses pelatihan dan evaluasi.</li>
                @else
                    <li>Model operasional baru digunakan setelah tersedia minimal 90 hari kalender, 56 sampel pelatihan, serta 14 sampel evaluasi kronologis. Jika belum cukup, halaman menampilkan estimasi statistik.</li>
                @endif
                <li>Perubahan musiman, hari libur, promosi, dan kapasitas operasional belum menjadi fitur model.</li>
                <li>Prediksi dibatasi minimal nol dan dibulatkan menjadi bilangan bulat.</li>
            </ul>
        </x-card>
    </div>
</div>
