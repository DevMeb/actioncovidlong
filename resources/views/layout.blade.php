{{-- Layout provisoire : structure et contenus en place, le design viendra avec la maquette (étape 2). --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }} – {{ config('app.name') }}</title>
    @include('partials.favicons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-lg leading-relaxed">
    <a href="#contenu" class="sr-only focus:not-sr-only">Aller au contenu</a>

    <header>
        <a href="/">
            <img src="{{ Vite::asset('resources/brand/logo-acl-icone.svg') }}" width="160" height="88"
                 alt="{{ $association->nom }} – Accueil">
        </a>
        <nav aria-label="Menu principal">
            <ul>
                <s:nav:main>
                    <li>
                        <a href="{{ $url }}" @if ($is_current) aria-current="page" @endif
                           @if (\Statamic\View\Blade\value($bouton ?? false)) data-bouton @endif>{{ $title }}</a>
                        @if (! empty($children))
                            <ul>
                                @foreach ($children as $enfant)
                                    <li><a href="{{ $enfant['url'] }}">{{ $enfant['title'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                </s:nav:main>
            </ul>
        </nav>
    </header>

    <main id="contenu" class="mx-auto max-w-3xl p-6">
        @yield('contenu')
    </main>

    <footer>
        <img src="{{ Vite::asset('resources/brand/logo-acl.svg') }}" width="240" height="173" alt="{{ $association->nom }}"
             loading="lazy">
        <p>{{ $association->slogan }}</p>
        <nav aria-label="Informations légales">
            <ul>
                <s:nav:pied_de_page>
                    <li><a href="{{ $url }}">{{ $title }}</a></li>
                </s:nav:pied_de_page>
            </ul>
        </nav>
        <p>{{ $avertissement_medical->texte }}</p>
    </footer>
</body>
</html>
