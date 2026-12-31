<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Masuk') — Atma Stir</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('storage/logo/AtmaStirLogo.svg') }}">
    <link rel="shortcut icon" href="{{ asset('storage/logo/AtmaStirLogo.svg') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-dvh bg-canvas font-sans text-ink antialiased">
    @yield('content')

    <x-toast />
    @stack('scripts')
</body>
</html>
