<!DOCTYPE html>
<html lang="id" class="scroll-smooth washlog-landing-root" data-type="software">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#48A2FA">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="description" content="Washlog membantu bisnis laundry mencatat pesanan, memantau status cucian, dan mengelola operasional dalam satu platform yang sederhana.">
    <title>Washlog — Operasional laundry lebih teratur</title>
    @if (is_file(public_path('images/washlog-laundry-hero.webp')))
        <link rel="preload" as="image" href="{{ asset('images/washlog-laundry-hero.webp') }}" fetchpriority="high">
    @endif
    @fonts
    @vite(['resources/css/app.css', 'resources/js/landing.js'])
</head>
<body class="landing-page min-w-80 bg-white font-sans text-slate-900 antialiased">
    <header class="sticky top-0 z-50 border-b border-white/10 bg-wash-ink text-white shadow-sm shadow-wash-navy/10 backdrop-blur-xl">
        <nav class="mx-auto flex min-h-[4.5rem] max-w-7xl items-center justify-between gap-5 px-4 sm:px-6 lg:min-h-[5rem] lg:px-10" aria-label="Navigasi utama">
            <a href="{{ url('/') }}" class="shrink-0 text-xl font-extrabold tracking-tight text-white sm:text-2xl" aria-label="Washlog, beranda">WASHLOG<span class="text-wash-gold">.</span></a>

            <div class="hidden items-center gap-8 md:flex">
                <a class="landing-nav-link text-sm font-medium text-blue-100 transition hover:text-white" href="#fitur">Fitur</a>
                <a class="landing-nav-link text-sm font-medium text-blue-100 transition hover:text-white" href="#cara-kerja">Cara Kerja</a>
            </div>

            <div class="hidden items-center gap-3 md:flex">
                <a class="wash-press inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold text-white transition hover:bg-white/10" href="{{ route('login') }}">Masuk</a>
                <a class="wash-press inline-flex min-h-11 items-center justify-center rounded-full bg-wash-gold px-5 text-sm font-bold text-wash-navy shadow-lg shadow-wash-navy/20 transition hover:bg-amber-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="{{ route('register') }}">Daftar</a>
            </div>

            <button type="button" class="inline-flex size-11 items-center justify-center rounded-full border border-white/20 text-white transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-gold md:hidden" aria-label="Buka menu navigasi" aria-controls="mobile-menu" aria-expanded="false" data-menu-toggle>
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </nav>

        <div id="mobile-menu" class="mobile-menu-panel absolute inset-x-0 top-full border-t border-white/10 bg-wash-deep px-4 py-4 shadow-xl md:hidden" data-menu-panel hidden>
            <div class="mx-auto flex max-w-7xl flex-col gap-1">
                <a class="flex min-h-12 items-center rounded-xl px-3 text-sm font-semibold text-white hover:bg-white/10" href="#fitur">Fitur</a>
                <a class="flex min-h-12 items-center rounded-xl px-3 text-sm font-semibold text-white hover:bg-white/10" href="#cara-kerja">Cara Kerja</a>
                <a class="flex min-h-12 items-center rounded-xl px-3 text-sm font-semibold text-white hover:bg-white/10" href="{{ route('login') }}">Masuk</a>
                <a class="wash-press mt-2 flex min-h-12 items-center justify-center rounded-full bg-wash-gold px-4 text-sm font-bold text-wash-navy" href="{{ route('register') }}">Daftar</a>
            </div>
        </div>
    </header>

    <main>
        <section class="hero-wash-art relative isolate text-white" aria-labelledby="hero-title">
            <div class="hero-grid pointer-events-none absolute inset-0 -z-10 opacity-70" aria-hidden="true"></div>
            <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-5 px-5 py-9 sm:gap-8 sm:px-8 sm:py-12 lg:min-h-[calc(100svh-5rem)] lg:grid-cols-[minmax(0,1.22fr)_minmax(0,1fr)] lg:gap-8 lg:px-10 lg:py-10">
                <div class="min-w-0 max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/30 bg-white/10 px-4 py-2 text-[11px] font-bold uppercase tracking-[0.16em] text-white sm:text-xs">
                        <span class="size-2 rounded-full bg-wash-gold" aria-hidden="true"></span>
                        Operasional laundry, lebih teratur
                    </span>
                    <h1 id="hero-title" class="hero-reveal landing-hero-title mt-7 max-w-[13ch] text-5xl font-extrabold leading-[0.98] tracking-[-0.055em] sm:text-6xl lg:text-7xl xl:text-8xl">Pesanan laundry, <span class="text-wash-gold">jelas statusnya.</span></h1>
                    <p class="hero-reveal landing-hero-lead mt-6 max-w-xl text-base leading-7 text-wash-muted sm:text-lg sm:leading-8">Catat layanan dan pembayaran, lalu pantau cucian dari diterima sampai siap diambil.</p>
                    <div class="hero-reveal landing-hero-actions mt-7 flex flex-col gap-3 min-[420px]:flex-row">
                        <a href="{{ route('register') }}" class="wash-press inline-flex min-h-12 items-center justify-center gap-3 rounded-full bg-wash-gold px-6 font-bold text-wash-navy shadow-xl shadow-wash-navy/15 transition duration-150 hover:-translate-y-0.5 hover:bg-amber-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            Mulai Sekarang
                            <svg class="landing-cta-arrow size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                        <a href="{{ route('login') }}" class="wash-press inline-flex min-h-12 items-center justify-center rounded-full border border-white/35 bg-white/10 px-6 font-semibold text-white transition duration-150 hover:bg-white/20">Masuk</a>
                    </div>
                    <p class="mt-5 text-xs text-white/80">Pesanan, status, dan pembayaran dalam satu alur.</p>
                </div>

                <div class="hero-reveal landing-hero-visual hero-visual relative mx-auto flex min-h-[17rem] w-full items-center justify-center sm:min-h-[22rem] lg:min-h-[min(76vh,42rem)]" data-enter>
                    <div class="flex w-full items-center justify-center">
                        @if (is_file(public_path('images/washlog-laundry-hero.webp')))
                            <img data-hero-image src="{{ asset('images/washlog-laundry-hero.webp') }}" alt="Ilustrasi mesin cuci Washlog" class="hero-washer-image w-full max-w-[34rem] object-contain" width="1254" height="1254" fetchpriority="high">
                            <div data-hero-fallback class="hidden max-w-sm text-center text-wash-navy" role="img" aria-label="Tahapan pesanan laundry: diterima, diproses, dan siap diambil">
                                <p class="text-4xl font-extrabold leading-[0.98] tracking-tight sm:text-5xl">Diterima.<br>Diproses.<br><span class="text-wash-ink">Siap diambil.</span></p>
                                <p class="mt-3 text-sm leading-6 text-wash-navy/70">Status pesanan tercatat dalam satu alur.</p>
                            </div>
                        @else
                            <div class="flex max-w-sm flex-col justify-between p-6 text-wash-navy sm:p-9" role="img" aria-label="Tahapan pesanan laundry: diterima, diproses, dan siap diambil">
                                <span class="inline-flex w-fit rounded-full bg-white px-3 py-1.5 text-[10px] font-bold uppercase tracking-[0.16em] text-wash-navy/65">Alur kerja laundry</span>
                                <div class="max-w-sm">
                                    <p class="text-4xl font-extrabold leading-[0.98] tracking-tight sm:text-5xl">Diterima.<br>Diproses.<br><span class="text-wash-ink">Siap diambil.</span></p>
                                    <p class="mt-3 text-sm leading-6 text-wash-navy/70">Status pesanan tercatat dalam satu alur.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="border-b border-wash-gold/50 bg-wash-gold" aria-label="Ringkasan Washlog">
            <div class="mx-auto grid max-w-7xl divide-y divide-wash-navy/15 px-5 py-5 sm:grid-cols-3 sm:divide-x sm:divide-y-0 sm:px-8 lg:px-10">
                <div class="flex items-center gap-4 py-5 sm:justify-center sm:py-3 lg:gap-5">
                    <span class="text-5xl font-extrabold leading-none tracking-tight text-wash-navy sm:text-6xl">4</span>
                    <span><span class="block text-sm font-bold text-wash-navy">Tahap status utama</span><span class="mt-1 block text-xs text-wash-navy/80">Pembatalan ditangani terpisah</span></span>
                </div>
                <div class="flex items-center gap-4 py-5 sm:justify-center sm:py-3 lg:gap-5">
                    <span class="text-5xl font-extrabold leading-none tracking-tight text-wash-navy sm:text-6xl">3</span>
                    <span><span class="block text-sm font-bold text-wash-navy">Peran pengguna</span><span class="mt-1 block text-xs text-wash-navy/80">Owner, kasir, pelanggan</span></span>
                </div>
                <div class="flex items-center gap-4 py-5 sm:justify-center sm:py-3 lg:gap-5">
                    <span class="text-5xl font-extrabold leading-none tracking-tight text-wash-navy sm:text-6xl">7</span>
                    <span><span class="block text-sm font-bold text-wash-navy">Hari proyeksi</span><span class="mt-1 block text-xs text-wash-navy/65">Perkiraan order dari riwayat</span></span>
                </div>
            </div>
        </section>

        <section id="fitur" class="landing-anchor-target bg-wash-navy px-5 py-14 text-white sm:px-8 sm:py-18 lg:px-10 lg:py-20" tabindex="-1" aria-labelledby="features-title">
            <div class="mx-auto max-w-7xl">
                <x-section-heading id="features-title" class="landing-word-heading" eyebrow="Fitur Washlog" title="Satu alur untuk pekerjaan harian." description="Status cucian, transaksi, dan proyeksi operasional bisa ditinjau dari workspace yang sama." light />
                <div class="mt-9 grid gap-4 lg:mt-11 lg:grid-cols-[1.15fr_0.85fr]" data-motion-group="features">
                    <article class="landing-feature-card flex min-h-72 flex-col justify-between rounded-[1.75rem] bg-wash-ink p-6 sm:p-8 lg:min-h-80 lg:p-10" data-motion-item>
                        <div class="flex items-start justify-between gap-5">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.16em] text-white">01 / Alur pesanan</p>
                                <h3 class="mt-5 max-w-md text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl">Tahu cucian sedang di tahap mana.</h3>
                            </div>
                            <span class="hidden text-6xl font-extrabold leading-none tracking-tight text-wash-gold sm:block">01</span>
                        </div>
                        <div>
                            <p class="max-w-lg text-sm leading-6 text-white/85">Catat pesanan, lalu ikuti statusnya dari diterima sampai siap diambil.</p>
                            <div class="mt-6 flex flex-wrap gap-2" aria-label="Tahapan pesanan">
                                <span class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-wash-navy">Diterima</span>
                                <span class="rounded-full bg-wash-gold px-3 py-1.5 text-xs font-semibold text-wash-navy">Diproses</span>
                                <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-semibold text-white">Siap diambil</span>
                                <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-semibold text-white">Selesai</span>
                            </div>
                        </div>
                    </article>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                        <article class="landing-feature-card rounded-[1.75rem] bg-white p-5 text-wash-navy sm:p-6" data-motion-item>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-wash-ink">02 / Transaksi</p>
                            <h3 class="mt-4 text-xl font-extrabold tracking-tight sm:text-2xl">Pembayaran dan nota</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">Catat pembayaran dan tinjau riwayat transaksi pesanan.</p>
                        </article>
                        <article class="landing-feature-card rounded-[1.75rem] bg-wash-gold p-5 text-wash-navy sm:p-6" data-motion-item>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-wash-navy/65">03 / Perencanaan</p>
                            <h3 class="mt-4 text-xl font-extrabold tracking-tight sm:text-2xl">Proyeksi order</h3>
                            <p class="mt-2 text-sm leading-6 text-wash-navy/75">Lihat perkiraan tujuh hari berdasarkan riwayat operasional.</p>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="landing-anchor-target bg-white px-5 py-14 sm:px-8 sm:py-18 lg:px-10 lg:py-20" tabindex="-1" aria-labelledby="steps-title">
            <div class="mx-auto max-w-7xl">
                <div class="mx-auto text-center">
                    <x-section-heading id="steps-title" class="landing-word-heading" eyebrow="Alur sederhana" title="Cara kerja Washlog" description="Tiga langkah yang menjaga proses laundry tetap mudah dipahami." />
                </div>
                <ol class="relative mt-9 grid grid-cols-1 gap-5 md:grid-cols-3 lg:mt-11 lg:gap-7" data-motion-group="steps">
                    @foreach ([['01', 'Antar Cucian', 'Pelanggan menyerahkan cucian dan petugas mencatat pesanan.'], ['02', 'Pantau Status', 'Status cucian diperbarui selama proses pengerjaan.'], ['03', 'Ambil Saat Selesai', 'Pelanggan mengambil cucian ketika pesanan selesai.']] as [$number, $title, $description])
                        <li class="landing-step-card relative rounded-3xl border border-slate-200 bg-wash-soft p-6 sm:p-8" data-motion-item>
                            <span class="landing-step-number text-5xl font-extrabold leading-none tracking-tight text-wash-ink">{{ $number }}</span>
                            <span class="mt-4 block text-xs font-bold tracking-[0.16em] text-wash-navy">LANGKAH</span>
                            <h3 class="mt-6 text-xl font-semibold tracking-tight text-wash-navy">{{ $title }}</h3>
                            <p class="mt-3 text-sm leading-6 text-slate-600">{{ $description }}</p>
                            @if (! $loop->last)
                                <span class="absolute -right-4 top-1/2 z-10 hidden size-8 -translate-y-1/2 place-items-center rounded-full border border-slate-200 bg-white text-wash-ink md:grid" aria-hidden="true">→</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="px-5 pb-14 sm:px-8 sm:pb-16 lg:px-10 lg:pb-20" aria-labelledby="final-cta-title">
            <div class="hero-wash-art relative mx-auto max-w-7xl overflow-hidden rounded-[2rem] px-6 py-12 text-center text-white sm:rounded-[2.5rem] sm:px-12 sm:py-16 lg:px-20 lg:py-20">
                <div class="hero-grid pointer-events-none absolute inset-0 opacity-60" aria-hidden="true"></div>
                <div class="relative mx-auto max-w-3xl">
                    <x-section-heading id="final-cta-title" class="landing-word-heading mx-auto" eyebrow="Mulai dengan rapi" title="Kelola laundry dengan cara yang lebih sederhana." description="Mulai gunakan Washlog untuk mencatat pesanan dan memberikan pengalaman layanan yang lebih teratur." light />
                    <a href="{{ route('register') }}" class="wash-press mt-8 inline-flex min-h-12 items-center justify-center gap-3 rounded-full bg-wash-gold px-7 font-bold text-wash-navy shadow-xl shadow-wash-navy/15 transition duration-150 hover:-translate-y-0.5 hover:bg-amber-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" data-scroll-reveal>Buat Akun <span aria-hidden="true">→</span></a>
                </div>
                <span class="pointer-events-none absolute -right-12 -top-20 size-56 rounded-full border border-white/10" aria-hidden="true"></span>
                <span class="pointer-events-none absolute -bottom-28 -left-10 size-64 rounded-full border border-white/10" aria-hidden="true"></span>
            </div>
        </section>
    </main>

    <footer class="bg-wash-navy px-5 py-12 text-white sm:px-8 lg:px-10 lg:py-14">
        <div class="mx-auto grid max-w-7xl gap-10 sm:grid-cols-[1fr_auto] sm:items-start">
            <div class="max-w-md">
                <a href="{{ url('/') }}" class="text-4xl font-black leading-none tracking-[-0.06em] text-wash-blue sm:text-6xl" aria-label="Washlog, beranda">WASHLOG<span class="text-wash-gold">.</span></a>
                <p class="mt-4 text-sm leading-6 text-wash-muted">Pesanan, status cucian, dan pembayaran laundry dalam satu sistem.</p>
            </div>
            <nav class="flex flex-wrap gap-x-6 gap-y-3 sm:justify-end" aria-label="Navigasi footer">
                <a href="{{ url('/') }}" class="min-h-10 text-sm font-medium text-blue-100 hover:text-wash-gold">Beranda</a>
                <a href="#fitur" class="min-h-10 text-sm font-medium text-blue-100 hover:text-wash-gold">Fitur</a>
                <a href="#cara-kerja" class="min-h-10 text-sm font-medium text-blue-100 hover:text-wash-gold">Cara Kerja</a>
                <a href="{{ route('login') }}" class="min-h-10 text-sm font-medium text-blue-100 hover:text-wash-gold">Masuk</a>
            </nav>
        </div>
        <div class="mx-auto mt-10 max-w-7xl border-t border-white/10 pt-5 text-xs text-wash-muted sm:mt-12">
            © 2026 Washlog. Sistem manajemen laundry.
        </div>
    </footer>
</body>
</html>
