@php
    $role = auth()->user()->role;
    $roleLabel = match ($role) {
        'owner' => 'Owner',
        'kasir' => 'Kasir',
        default => 'Pelanggan',
    };
    $navigation = match ($role) {
        'owner' => [
            ['label' => 'Dashboard', 'href' => route('owner.dashboard'), 'route' => 'owner.dashboard'],
            ['label' => 'Layanan', 'href' => route('owner.layanan.index'), 'route' => 'owner.layanan.*', 'navigate' => true],
            ['label' => 'Kasir', 'href' => route('owner.kasir.index'), 'route' => 'owner.kasir.*', 'navigate' => true],
            ['label' => 'Pelanggan', 'href' => route('owner.pelanggan.index'), 'route' => 'owner.pelanggan.*', 'navigate' => true],
            ['label' => 'Laporan', 'href' => route('owner.reports.index'), 'route' => 'owner.reports.*', 'navigate' => true],
            ['label' => 'Pengeluaran', 'href' => route('owner.expenses.index'), 'route' => 'owner.expenses.*', 'navigate' => true],
            ['label' => 'Prediksi', 'href' => route('owner.forecasts.index'), 'route' => 'owner.forecasts.*', 'navigate' => true],
        ],
        'kasir' => [
            ['label' => 'Antrean', 'href' => route('kasir.dashboard'), 'route' => 'kasir.dashboard', 'navigate' => true],
            ['label' => 'Order Baru', 'href' => route('kasir.order.create'), 'route' => 'kasir.order.create'],
            ['label' => 'Pelanggan', 'href' => route('kasir.pelanggan.index'), 'route' => 'kasir.pelanggan.*', 'navigate' => true],
        ],
        default => [
            ['label' => 'Pesanan', 'href' => route('pelanggan.pesanan'), 'route' => 'pelanggan.pesanan*', 'navigate' => true],
            ['label' => 'Notifikasi', 'href' => route('pelanggan.notifikasi'), 'route' => 'pelanggan.notifikasi', 'navigate' => true],
            ['label' => 'Chatbot FAQ', 'href' => route('pelanggan.chatbot.index'), 'route' => 'pelanggan.chatbot.*', 'navigate' => true],
            ['label' => 'Profil', 'href' => route('pelanggan.profil'), 'route' => 'pelanggan.profil', 'navigate' => true],
        ],
    };
    $mobileNavigation = in_array($role, ['owner', 'pelanggan'], true)
        ? $navigation
        : array_slice($navigation, 0, 3);
    $mobileNavigationColumns = match ($role) {
        'owner' => 'grid-cols-4 sm:grid-cols-7',
        'pelanggan' => 'grid-cols-4',
        default => 'grid-cols-3',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101C2E">
    <title>@yield('title', $title ?? 'Workspace | Washlog')</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body data-session-protected class="min-h-dvh bg-[#f5f9fd] font-sans text-slate-900 antialiased">
    <a href="#workspace-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-3 focus:text-wash-navy">Lewati ke konten</a>
    <x-flash-alerts />
    <div class="min-h-dvh lg:pl-72">
        <aside class="wash-dark fixed inset-y-0 left-0 z-30 hidden w-72 flex-col overflow-y-auto bg-wash-navy px-5 py-6 text-white lg:flex">
            <a href="{{ url('/') }}" class="px-3 text-xl font-extrabold tracking-tight text-white" aria-label="Washlog, beranda">WASHLOG<span class="text-wash-gold">.</span></a>
            <div class="mt-8 rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-4">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-wash-gold">Workspace</p>
                <p class="mt-1 text-lg font-bold">{{ $roleLabel }}</p>
            </div>
            <nav class="mt-8 flex-1 space-y-1" aria-label="Navigasi utama">
                <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-300">Menu</p>
                @foreach ($navigation as $item)
                    <x-nav-item
                        :href="$item['href']"
                        :label="$item['label']"
                        :active="$item['route'] !== null && request()->routeIs($item['route'])"
                        :disabled="$item['href'] === null"
                        :navigate="$item['navigate'] ?? false"
                        dark
                    />
                @endforeach
            </nav>
            <div class="border-t border-white/10 pt-5">
                <div class="flex items-center gap-3 px-2">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-wash-gold font-bold text-wash-navy" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-400">{{ $roleLabel }}</p>
                    </div>
                </div>
            </div>
        </aside>

        <div class="min-h-dvh">
            <header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white">
                <div class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:min-h-[4.75rem] lg:px-10">
                    <div class="flex min-w-0 items-center gap-3">
                        <a href="{{ url('/') }}" class="text-lg font-extrabold tracking-tight text-wash-navy lg:hidden" aria-label="Washlog, beranda">WASHLOG<span class="text-wash-ink">.</span></a>
                    <div class="hidden lg:block">
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-wash-ink">Washlog</p>
                            <p class="text-sm font-semibold text-wash-navy">{{ $roleLabel }} workspace</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="hidden max-w-44 truncate text-sm font-semibold text-slate-700 sm:block">{{ auth()->user()->name }}</span>
                        <a href="{{ route('account.password.edit') }}" class="inline-flex min-h-10 items-center rounded-full border border-slate-200 bg-white px-3.5 text-xs font-semibold text-wash-navy transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue">Ubah Password</a>
                        <livewire:auth.logout-button />
                    </div>
                </div>
            </header>

            <main id="workspace-content" tabindex="-1" @class(['mx-auto max-w-7xl px-4 pt-7 sm:px-6 sm:pt-9 lg:px-10 lg:pb-12', 'pb-40 sm:pb-28' => $role === 'owner', 'pb-28' => $role !== 'owner'])>
                <div class="mb-7 flex flex-col justify-between gap-4 sm:mb-9 sm:flex-row sm:items-end">
                    <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-wash-ink">{{ $roleLabel }} / Washlog</p>
                        <h1 class="mt-1 text-3xl font-extrabold leading-tight tracking-tight text-wash-navy sm:text-4xl">@yield('page-title', $pageTitle ?? $title ?? 'Dashboard')</h1>
                        @hasSection('page-description')
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">@yield('page-description')</p>
                        @elseif (isset($pageDescription))
                            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">{{ $pageDescription }}</p>
                        @endif
                    </div>
                    <p class="shrink-0 text-sm font-medium text-slate-500">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}</p>
                </div>

                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </main>
        </div>
    </div>

    <nav class="fixed inset-x-3 bottom-3 z-40 grid {{ $mobileNavigationColumns }} gap-1 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-900/10 lg:hidden" aria-label="Navigasi mobile">
        @foreach ($mobileNavigation as $item)
            <x-nav-item
                :href="$item['href']"
                :label="$item['label']"
                :active="$item['route'] !== null && request()->routeIs($item['route'])"
                :disabled="$item['href'] === null"
                :navigate="$item['navigate'] ?? false"
                compact
            />
        @endforeach
    </nav>
    @livewireScripts
</body>
</html>
