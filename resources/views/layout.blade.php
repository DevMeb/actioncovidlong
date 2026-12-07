{{-- Layout provisoire (étape 1) : le vrai gabarit viendra avec le design system (étape 2). --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }} – {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-lg leading-relaxed">
    <a href="#contenu" class="sr-only focus:not-sr-only">Aller au contenu</a>
    <main id="contenu" class="mx-auto max-w-3xl p-6">
        {!! $template_content !!}
    </main>
</body>
</html>
