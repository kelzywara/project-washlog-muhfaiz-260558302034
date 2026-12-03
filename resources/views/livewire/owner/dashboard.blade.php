<div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Order aktif"
            :value="number_format($dashboard['activeOrderCount'], 0, ',', '.')"
            description="Diterima, diproses, atau siap diambil"
        />
        <x-stat-card
            label="Total pelanggan"
            :value="number_format($dashboard['customerCount'], 0, ',', '.')"
            description="Pelanggan yang tercatat di Washlog"
        />
        <x-stat-card
            label="Layanan aktif"
            :value="number_format($dashboard['activeServiceCount'], 0, ',', '.')"
            description="Tersedia untuk order baru"
        />
        <x-stat-card
            label="Kas diterima hari ini"
            :value="$pricing->formatRupiah($pricing->formatCents($dashboard['cashReceivedTodayCents']))"
            description="Pembayaran berhasil berdasarkan waktu WIB"
        />
    </div>

    <div class="mt-7 grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
        <x-card class="overflow-hidden p-0">
            <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                <div>
                    <p class="text-lg font-bold text-wash-navy">Aktivitas order terbaru</p>
                    <p class="mt-1 text-sm text-slate-500">Lima order terakhir berdasarkan waktu diterima.</p>
                </div>
                <span class="w-fit rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-wash-ink">5 terbaru</span>
            </div>

            @if ($dashboard['recentOrders']->isEmpty())
                <div class="grid min-h-64 place-items-center px-6 py-10 text-center">
                    <div class="max-w-sm">
                        <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-blue-50 text-wash-ink" aria-hidden="true">
                            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h10A2.25 2.25 0 0 1 19.25 6v12A2.25 2.25 0 0 1 17 20.25H7A2.25 2.25 0 0 1 4.75 18V6A2.25 2.25 0 0 1 7 3.75Z"/><path stroke-linecap="round" d="M8 7.75h8M8 11.75h8M8 15.75h4"/></svg>
                        </span>
                        <h2 class="mt-4 text-lg font-bold text-wash-navy">Belum ada order</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-500">Aktivitas terbaru akan muncul setelah order pertama dicatat.</p>
                    </div>
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($dashboard['recentOrders'] as $order)
                        <li class="grid gap-3 px-5 py-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:px-7" data-dashboard-order="{{ $order->order_number }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate font-bold text-wash-navy">{{ $order->order_number }}</p>
                                    <x-status-badge :status="$order->status" />
                                </div>
                                <p class="mt-1 truncate text-sm text-slate-600">{{ $order->customer->name }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Diterima {{ $order->received_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') }} WIB
                                </p>
                            </div>
                            <p class="font-bold tabular-nums text-wash-navy sm:text-right">{{ $pricing->formatRupiah((string) $order->total_amount) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card class="p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-lg font-bold text-wash-navy">Ringkasan status</p>
                    <p class="mt-1 text-sm text-slate-500">Jumlah order pada setiap tahap utama.</p>
                </div>
                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-wash-ink">Terkini</span>
            </div>
            <ul class="mt-6 space-y-4">
                @foreach (['diterima', 'diproses', 'siap_diambil', 'selesai'] as $status)
                    <li class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4 last:border-0 last:pb-0">
                        <x-status-badge :status="$status" />
                        <span class="text-lg font-bold tabular-nums text-wash-navy" data-dashboard-status="{{ $status }}">
                            {{ number_format($dashboard['statusCounts'][$status], 0, ',', '.') }}
                        </span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-5 text-xs leading-5 text-slate-500">Order dibatalkan tidak dihitung sebagai order aktif.</p>
        </x-card>
    </div>

    <section class="mt-7">
        <x-section-heading eyebrow="Ruang kerja" title="Akses operasional" description="Kelola layanan, kasir, laporan, dan proyeksi dari satu tempat." />
        <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('owner.layanan.index') }}" wire:navigate class="flex min-h-28 items-center justify-between gap-4 rounded-3xl border border-blue-200 bg-white p-5 shadow-sm shadow-slate-900/5 transition hover:border-wash-blue/40 hover:shadow-md focus-visible:outline-wash-blue">
                <div>
                    <p class="font-semibold text-wash-navy">Kelola layanan</p>
                    <p class="mt-1 text-sm text-slate-500">Atur daftar layanan dan harga</p>
                </div>
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-50 text-wash-ink" aria-hidden="true">&#8594;</span>
            </a>
            <a href="{{ route('owner.kasir.index') }}" wire:navigate class="flex min-h-28 items-center justify-between gap-4 rounded-3xl border border-blue-200 bg-white p-5 shadow-sm shadow-slate-900/5 transition hover:border-wash-blue/40 hover:shadow-md focus-visible:outline-wash-blue">
                <div>
                    <p class="font-semibold text-wash-navy">Kelola kasir</p>
                    <p class="mt-1 text-sm text-slate-500">Atur akses petugas</p>
                </div>
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-50 text-wash-ink" aria-hidden="true">&#8594;</span>
            </a>
            <a href="{{ route('owner.reports.index') }}" wire:navigate class="flex min-h-28 items-center justify-between gap-4 rounded-3xl border border-blue-200 bg-white p-5 shadow-sm shadow-slate-900/5 transition hover:border-wash-blue/40 hover:shadow-md focus-visible:outline-wash-blue">
                <div>
                    <p class="font-semibold text-wash-navy">Lihat laporan</p>
                    <p class="mt-1 text-sm text-slate-500">Tinjau ringkasan order dan kas</p>
                </div>
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-50 text-wash-ink" aria-hidden="true">&#8594;</span>
            </a>
            <a href="{{ route('owner.forecasts.index') }}" wire:navigate class="flex min-h-28 items-center justify-between gap-4 rounded-3xl border border-amber-200 bg-white p-5 shadow-sm shadow-slate-900/5 transition hover:border-wash-gold/60 hover:shadow-md focus-visible:outline-wash-blue">
                <div>
                    <p class="font-semibold text-wash-navy">Prediksi order</p>
                    <p class="mt-1 text-sm text-slate-500">Tinjau proyeksi 7 hari berdasarkan histori</p>
                </div>
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-amber-50 text-wash-navy" aria-hidden="true">&#8594;</span>
            </a>
        </div>
        <div class="mt-4">
            <x-button :href="route('owner.expenses.index')" variant="secondary" size="small">Catat pengeluaran</x-button>
        </div>
    </section>
</div>
