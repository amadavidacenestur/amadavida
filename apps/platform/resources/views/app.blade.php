<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <meta name="color-scheme" content="light">
        <meta name="theme-color" content="#fffcff">
        <link rel="icon" href="{{ asset('brand/logo.webp') }}" type="image/webp">

        @if (! \Illuminate\Support\Facades\Vite::isRunningHot())
            <meta name="mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-status-bar-style" content="default">
            <link rel="manifest" href="{{ asset('app.webmanifest') }}">
            <link rel="apple-touch-icon" href="{{ asset('brand/pwa-192.png') }}">
            <meta name="service-worker" content="{{ route('pwa.worker', absolute: false) }}">
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>Amada Vida</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
