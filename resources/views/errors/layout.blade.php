<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | Washlog</title>
    <style>
        body { margin: 0; padding: 1.5rem; min-height: 100dvh; box-sizing: border-box; display: grid; place-items: center; background: #101c2e; color: #fff; font: 1rem/1.55 system-ui, sans-serif; }
        main { max-width: 32rem; }
        h1 { line-height: 1.15; margin: 1rem 0 0; }
        p { color: #d7eaff; }
        strong { color: #ffcf32; }
        a { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0 1rem; border-radius: 999px; background: #ffcf32; color: #101c2e; font-weight: 700; }
        a:focus-visible { outline: 3px solid #fff; outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <strong>Washlog · @yield('code')</strong>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
