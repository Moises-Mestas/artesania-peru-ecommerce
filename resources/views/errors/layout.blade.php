<!doctype html>
<html lang="es-PE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Artesanía Perú</title>
    <style>
        :root { color-scheme: light; background: #f9f5ee; color: #31231c; }
        body { box-sizing: border-box; margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; font: 1rem/1.6 system-ui, sans-serif; }
        main { width: min(100%, 33rem); }
        h1 { font: 500 clamp(2rem, 6vw, 3.25rem)/1.1 Georgia, serif; margin: 0; }
        p { margin: 1.25rem 0; }
        a { display: inline-block; padding: .65rem 1rem; border-radius: .5rem; background: #7c3e2c; color: #fff; font-weight: 600; text-decoration: none; }
        a:focus-visible { outline: 3px solid #31231c; outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        @if ($showHome ?? true)
            <a href="/">Volver a la tienda</a>
        @endif
    </main>
</body>
</html>
