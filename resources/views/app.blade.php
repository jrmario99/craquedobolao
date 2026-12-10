<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

        <title inertia>{{ config('app.name', 'Craque do Bolão') }}</title>

        <!-- SEO -->
        <meta name="description" content="Palpite, compete e zoa seus amigos no bolão de futebol mais animado do Brasil. Placar exato, ranking ao vivo e muito mais!">
        <meta name="robots" content="index, follow">

        <!-- Open Graph / WhatsApp / Facebook -->
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Craque do Bolão">
        <meta property="og:title" content="Craque do Bolão — Bolão de Futebol com Amigos">
        <meta property="og:description" content="Palpite, compete e zoa seus amigos no bolão de futebol mais animado do Brasil!">
        <meta property="og:image" content="{{ asset('og-image.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">

        <!-- Twitter Card -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Craque do Bolão — Bolão de Futebol com Amigos">
        <meta name="twitter:description" content="Palpite, compete e zoa seus amigos no bolão de futebol mais animado do Brasil!">
        <meta name="twitter:image" content="{{ asset('og-image.png') }}">

        <!-- PWA -->
        <meta name="theme-color" content="#1B4332">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="Craque do Bolão">
        <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        @if(config('services.vapid.public_key'))
        <meta name="vapid-public-key" content="{{ config('services.vapid.public_key') }}">
        @endif

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js').catch(function () {});
                });
            }
        </script>
    </body>
</html>
