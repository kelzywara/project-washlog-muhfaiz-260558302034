<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101C2E">
    <title>{{ $title ?? 'Nota Order | Washlog' }}</title>
    @fonts('outfit')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="receipt-layout min-h-dvh bg-slate-100 px-4 py-6 font-sans text-slate-900 antialiased sm:px-6 sm:py-10">
    <main class="receipt-main mx-auto w-full max-w-[460px]">
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
