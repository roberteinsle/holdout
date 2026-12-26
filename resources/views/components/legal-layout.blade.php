@props(['title'])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'de' ? 'de' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · Holdout</title>
    @include('partials.head-icons')
    @vite(['resources/css/app.css'])
</head>
<body class="bg-page text-fg antialiased">
    <main class="mx-auto max-w-2xl px-4 py-10 [&_a]:break-words [&_a]:text-primary [&_a]:underline [&_h2]:mt-10 [&_h2]:text-xl [&_h2]:font-semibold [&_li]:mt-1 [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-6">
        <a href="{{ url('/') }}">{{ app()->getLocale() === 'de' ? 'Zurück zu Holdout' : 'Back to Holdout' }}</a>
        <h1 class="heading-3 mt-8">{{ $title }}</h1>
        {{ $slot }}
        @include('partials.legal-links')
    </main>
</body>
</html>
