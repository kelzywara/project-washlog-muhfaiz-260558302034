<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#48A2FA">
    <title>@yield('title', $title ?? 'Akun | Washlog')</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-wash-navy font-sans text-slate-900 antialiased">
    <x-flash-alerts />
    <div class="wash-dark relative isolate flex min-h-screen flex-col overflow-hidden bg-wash-ink">
        <div class="pointer-events-none absolute inset-0 hero-grid opacity-30" aria-hidden="true"></div>

        <header class="relative z-10 mx-auto flex w-full max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-10">
            <a href="{{ url('/') }}" class="text-xl font-bold tracking-tight text-white sm:text-2xl" aria-label="Washlog, beranda">WASHLOG<span class="text-wash-gold">.</span></a>
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center rounded-full border border-white/20 px-4 text-sm font-semibold text-white transition hover:bg-white/10">Kembali ke beranda</a>
        </header>

        <main class="relative z-10 mx-auto grid w-full max-w-7xl flex-1 items-center gap-10 px-5 pb-12 pt-4 sm:px-8 lg:grid-cols-[1fr_0.9fr] lg:gap-16 lg:px-10 lg:py-12">
            <section class="hidden max-w-xl text-white lg:block">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-4 py-2 text-xs font-bold uppercase tracking-[0.18em] text-wash-muted">
                    <span class="size-2 rounded-full bg-wash-gold"></span>
                    Washlog untuk usaha laundry
                </span>
                <h1 class="mt-8 text-5xl font-semibold leading-[1.08] tracking-tight xl:text-6xl">Semua cucian, <span class="text-wash-gold">tercatat rapi.</span></h1>
                <p class="mt-6 max-w-lg text-lg leading-8 text-wash-muted">Masuk atau buat akun pelanggan untuk memulai pengalaman laundry yang lebih teratur.</p>
                <div class="relative mt-12 flex h-56 max-w-md items-center justify-center overflow-hidden rounded-[2rem] border border-white/15 bg-white/[0.06]">
                    <div class="absolute -right-10 -top-12 size-48 rounded-full border border-white/10"></div>
                    <div class="absolute -bottom-24 -left-10 size-56 rounded-full border border-white/10"></div>
                    <div class="relative flex h-40 w-56 flex-col rounded-3xl border border-white/25 bg-white/10 p-4 shadow-2xl backdrop-blur">
                        <div class="flex gap-2"><span class="size-2 rounded-full bg-wash-gold"></span><span class="size-2 rounded-full bg-white/50"></span><span class="size-2 rounded-full bg-white/30"></span></div>
                        <div class="washer-drum mx-auto mt-2 size-28 rounded-full border-4 border-white/50"></div>
                    </div>
                    <span class="absolute right-10 top-10 size-3 rounded-full border border-white/60"></span>
                    <span class="absolute bottom-8 left-12 size-5 rounded-full border border-wash-gold/70"></span>
                </div>
            </section>

            <section class="w-full" aria-label="Form akun">
                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </section>
        </main>

        <footer class="relative z-10 mx-auto w-full max-w-7xl px-5 pb-6 text-center text-xs text-wash-muted sm:px-8 lg:px-10">
            © {{ now()->year }} Washlog.
        </footer>
    </div>
    @livewireScripts
</body>
</html>
