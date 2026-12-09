<nav aria-labelledby="titre-sommaire" class="lg:sticky lg:top-6 lg:self-start">
    <h2 id="titre-sommaire" class="surtitre mb-3 text-gris-600">Sommaire</h2>
    <ol class="m-0 flex list-none flex-col gap-1 border-l-4 border-fuchsia-500 p-0 pl-4">
        @foreach ($sommaire->entrees() as $entree)
            <li><a href="#{{ $entree['id'] }}" class="block py-1 text-encre no-underline hover:text-fuchsia-700 hover:underline">{{ $entree['titre'] }}</a></li>
        @endforeach
    </ol>
</nav>
