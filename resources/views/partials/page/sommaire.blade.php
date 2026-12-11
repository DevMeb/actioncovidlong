{{--
    Sommaire généré à partir des intertitres H2 du contenu (App\Content\Support\Sommaire).
    - Petit écran : bloc dépliable en haut du contenu, fermé par défaut (n'éloigne pas le texte).
    - Grand écran : colonne de gauche qui reste visible pendant la lecture (sous la ligne du menu qui réapparaît).
    Deux rendus du même sommaire, un seul affiché selon la largeur ; identifiants distincts.
--}}
@php($liens = $sommaire->entrees())
<details class="group carte overflow-hidden lg:hidden">
    <summary class="flex min-h-13 cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 font-display font-extrabold tracking-[0.1em] text-encre uppercase [&::-webkit-details-marker]:hidden">
        Sommaire <span class="sr-only">({{ count($liens) }} parties)</span>
        <x-icone nom="chevron" class="shrink-0 text-fuchsia-700 transition-transform group-open:rotate-180 motion-reduce:transition-none" />
    </summary>
    <nav aria-label="Sommaire" class="border-t border-gris-200 px-5 pt-3 pb-4">
        <ol class="m-0 flex list-none flex-col gap-1 border-l-4 border-fuchsia-500 p-0 pl-4">
            @foreach ($liens as $entree)
                <li><a href="#{{ $entree['id'] }}" class="block py-1.5 text-encre no-underline hover:text-fuchsia-700 hover:underline">{{ $entree['titre'] }}</a></li>
            @endforeach
        </ol>
    </nav>
</details>
<nav aria-labelledby="titre-sommaire" class="max-lg:hidden lg:sticky lg:top-24 lg:max-h-[calc(100dvh-7rem)] lg:self-start lg:overflow-y-auto">
    <h2 id="titre-sommaire" class="surtitre mb-3 text-gris-600">Sommaire</h2>
    <ol class="m-0 flex list-none flex-col gap-1 border-l-4 border-fuchsia-500 p-0 pl-4">
        @foreach ($liens as $entree)
            <li><a href="#{{ $entree['id'] }}" class="block py-1 text-encre no-underline hover:text-fuchsia-700 hover:underline">{{ $entree['titre'] }}</a></li>
        @endforeach
    </ol>
</nav>
