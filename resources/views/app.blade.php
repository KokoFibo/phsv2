<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex, noai, noimageai">
    <meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet, noimageindex">
    <meta name="bingbot" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="tdm-reservation" content="1">
    <meta name="theme-color" content="#161a26">
    <meta name="color-scheme" content="light dark">
    <meta name="application-name" content="PHS">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="PHS">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="mobile-web-app-capable" content="yes">
    <title inertia data-inertia>{{ config('app.name') }}</title>
    <link rel="icon" href="/images/Logo_PHS_200x200.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    {{-- Apply the saved theme before first paint (no light/dark flash). Default is light. --}}
    <script>
        (function () {
            try {
                var t = @json(auth()->user()?->theme) || localStorage.getItem('phs-theme') || 'light';
                if (t === 'dark') document.documentElement.classList.add('app-dark');
            } catch (e) {}
        })();
    </script>
    @if (config('services.ga'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ config('services.ga') }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','{{ config('services.ga') }}',{send_page_view:false});</script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
