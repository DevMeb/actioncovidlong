{{--
    Liste paginée d'articles avec filtre par type.
    Paramètres : $articles (paginator), $types (collection valeur => libellé), $typeActif, $titreListe, $idListe,
    $fondGris (facultatif, vrai par défaut : bandeau gris clair de la maquette B).
--}}
<section aria-labelledby="{{ $idListe }}" @class(['bg-gris-100' => $fondGris ?? true]) id="liste-{{ $idListe }}">
<div class="conteneur py-16 md:py-20">
    <h2 id="{{ $idListe }}" class="titre-section mb-8 uppercase">{{ $titreListe }}</h2>

    @if ($types->count() > 1)
        <nav aria-label="Filtrer par type de publication" class="mb-10">
            <ul class="m-0 flex list-none flex-wrap gap-2 p-0">
                <li><a href="{{ request()->url() }}#liste-{{ $idListe }}" @class(['bouton', 'bouton-sombre' => ! $typeActif, 'bouton-contour' => $typeActif]) @if (! $typeActif) aria-current="true" @endif>Toutes</a></li>
                @foreach ($types as $valeur => $libelle)
                    <li><a href="{{ request()->url() }}?type={{ $valeur }}#liste-{{ $idListe }}" @class(['bouton', 'bouton-sombre' => $typeActif === $valeur, 'bouton-contour' => $typeActif !== $valeur]) @if ($typeActif === $valeur) aria-current="true" @endif>{{ $libelle }}</a></li>
                @endforeach
            </ul>
        </nav>
    @endif

    @if ($articles->isEmpty())
        <p class="carte m-0 p-8 text-center text-gris-700">
            {{ $typeActif ? 'Aucune publication de ce type pour le moment.' : 'Aucune publication pour le moment : revenez bientôt.' }}
        </p>
    @else
        <ul class="m-0 grid list-none gap-7 p-0 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($articles as $article)
                <li class="flex"><x-carte-article :article="$article" class="flex-1" /></li>
            @endforeach
        </ul>
        {{ $articles->links('vendor.pagination.acl') }}
    @endif
</div>
</section>
