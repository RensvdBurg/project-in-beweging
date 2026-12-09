<!doctype html>
{{--
    Layout van de app. Zelfde naam en secties als layouts.app van de website (title, body,
    $scripts, $bodyClass), zodat views van de site (resources/site/views) hier ongewijzigd werken.
    Verschil met de site: geen gebruiker uit de database en geen rondleidingen (nog).
--}}
@php
    // Een view van de site vraagt 'resources/js/x.js'; in de app staat die in resources/site/js
    // (tenzij de app een eigen versie heeft in resources/js).
    $appScripts = array_map(
        fn (string $script) => str_starts_with($script, 'resources/js/') && ! file_exists(base_path($script))
            ? 'resources/site/js/'.substr($script, strlen('resources/js/'))
            : $script,
        $scripts ?? [],
    );
@endphp
<html lang="nl">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1, viewport-fit=cover">

    <meta name="theme-color" content="#f7f8fa">

    <title>@yield('title', 'UpMove')</title>

    {{-- Montserrat, lokaal gebundeld door Vite --}}
    @fonts

    @vite(array_merge(['resources/css/app.css'], $appScripts))
</head>
<body @isset($bodyClass) class="{{ $bodyClass }}" @endisset>
    @yield('body')
</body>
</html>
