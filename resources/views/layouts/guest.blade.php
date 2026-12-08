<!doctype html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#071a33">
    <title>{{ config('clinic.training') ? '[TRAINING] ' : '' }}@yield('title', 'Sign in') · {{ \App\Support\Brand::name() }}</title>
    <script src="{{ asset('theme-init.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white">
@yield('content')
@include('partials.training-badge')
</body>
</html>
