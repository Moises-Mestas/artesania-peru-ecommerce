<!DOCTYPE html>
<html lang="es-PE" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #f9f5ee;
            }

            html.dark {
                background-color: #241c18;
            }
        </style>

        <link rel="icon" href="/editorial/icono-tienda.png" type="image/png" sizes="64x64">
        <link rel="apple-touch-icon" href="/editorial/icono-tienda.png">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title data-inertia="">{{ isset($seo) ? $seo['title'].' - '.config('app.name') : config('app.name') }}</title>
            <meta name="robots" content="{{ ($seo['indexable'] ?? false) ? 'index, follow' : 'noindex, follow' }}" data-inertia="robots">
            @isset($seo)
                <meta name="description" content="{{ $seo['description'] }}" data-inertia="description">
                <link rel="canonical" href="{{ $seo['canonical'] }}" data-inertia="canonical">
                <meta property="og:title" content="{{ $seo['title'] }}" data-inertia="og-title">
                <meta property="og:description" content="{{ $seo['description'] }}" data-inertia="og-description">
                <meta property="og:url" content="{{ $seo['canonical'] }}" data-inertia="og-url">
                <meta property="og:locale" content="es_PE" data-inertia="og-locale">
                @if ($seo['image'])
                    <meta property="og:image" content="{{ $seo['image'] }}" data-inertia="og-image">
                @endif
                @if ($seo['structuredData'])
                    <script type="application/ld+json" data-inertia="structured-data">{!! \Illuminate\Support\Js::encode($seo['structuredData']) !!}</script>
                @endif
            @endisset
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <a href="#contenido-principal" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-[100] focus:rounded-md focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground focus:outline-2 focus:outline-offset-2 focus:outline-ring">Ir al contenido</a>
        @if(\App\Support\LocalDemo::active())
            <aside class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 bg-[#7c3e2c] px-4 py-2 text-center text-sm font-medium text-white" aria-label="Entorno de demostración">
                <span>Demostración local · Datos ficticios · Pagos simulados</span>
                <a class="underline underline-offset-2" href="{{ route('demo.credits') }}">Créditos de las imágenes</a>
            </aside>
        @endif
        <x-inertia::app />
    </body>
</html>
