@props(['title' => 'MINGLE', 'noindex' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @if ($noindex)<meta name="robots" content="noindex,nofollow">@endif
    <title>{{ $title }} · MINGLE</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
<x-ambient />
<main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
    <a href="{{ url('/') }}" class="mb-6 text-2xl font-extrabold tracking-tight">MINGLE</a>
    <div class="glass glass-strong p-6">{{ $slot }}</div>
</main>
</body>
</html>
