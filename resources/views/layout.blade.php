<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')
    @include('partials.favicons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#contenu"
       class="bouton bouton-primaire sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50">Aller au contenu</a>

    <div class="bandeau-tricolore" aria-hidden="true"></div>
    @include('partials.site.en-tete')

    <main id="contenu" tabindex="-1" class="flex-1 focus:outline-none">
        @yield('contenu')
    </main>

    @include('partials.site.pied-de-page')
</body>
</html>
