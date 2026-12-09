@extends('layout')

@php
    [$sloganDebut, $sloganFin] = array_pad(explode(', ', $site['slogan'] ?? '', 2), 2, null);
    // Classes complètes (Tailwind ne détecte pas les classes construites dynamiquement).
    // Aplats des axes : blanc sur la variante foncée (≥ 6). Engagements sur fond nuit : blanc, puis les
    // teintes de la charte, lisibles en gros caractères (fuchsia-300 7,08, bleu-500 5,65, vert-500 5,35).
    $aplatsAxes = ['fuchsia' => 'bg-fuchsia-700', 'bleu' => 'bg-bleu-700', 'vert' => 'bg-vert-700'];
    $couleursEngagements = ['text-white', 'text-fuchsia-300', 'text-bleu-500', 'text-vert-500'];
    $colonnesAxes = [1 => '', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3'][min(count($site['axes'] ?? []), 3)] ?? '';
    $photos = \App\Content\Support\Valeurs::liste($mobilisations_photos)
        ->map(fn ($photo) => \App\Content\Support\ImageResponsive::depuis($photo))->filter()->values();
    if ($photos->isEmpty()) {
        $photos = collect([\App\Content\Support\ImageResponsive::marque('mosaique-actions', [480, 960, 1600], 1800, 1800,
            'Mosaïque de photos en noir et blanc des mobilisations de l’association : rassemblements devant des hôpitaux, pancartes « Urgence sanitaire », « Recherche et traitements », « Ce n’est pas dans notre tête, c’est dans nos organes »')]);
    }
    // Mosaïque du bandeau : deux rangées sur grand écran (7 photos → 4 + 3) dans une grille de 12 colonnes ;
    // deux colonnes sur mobile, la dernière photo d'un nombre impair occupant toute la largeur.
    $photos = $photos->take(8);
    $nbPhotos = $photos->count();
    $premiereRangee = $nbPhotos <= 4 ? $nbPhotos : (int) ceil($nbPhotos / 2);
    $largeurs = [1 => 'md:col-span-12', 2 => 'md:col-span-6', 3 => 'md:col-span-4', 4 => 'md:col-span-3'];
    $classesPhotos = $photos->keys()->map(fn ($i) => implode(' ', array_filter([
        $largeurs[$i < $premiereRangee ? $premiereRangee : $nbPhotos - $premiereRangee] ?? 'md:col-span-3',
        $nbPhotos % 2 === 1 && $i === $nbPhotos - 1 ? 'max-md:col-span-2' : null,
    ])))->all();
    $escargot = \App\Content\Support\ImageResponsive::depuis($comprendre_image)
        ?? \App\Content\Support\ImageResponsive::marque('escargot', [480, 960], 960, 948,
            'Illustration : un escargot sous oxygène, portant un virus en ballon, avec le texte « Le COVID loooong »');
    $publications = \App\Seo\Publications::class;
    $articles = app($publications)->articles((int) ($publications_nombre->value() ?: 3));
    // Grande carte « à la une » seulement si l'article le plus récent a une image (sinon grand vide blanc).
    $aLaUne = $articles->isNotEmpty() && \App\Content\Support\ImageResponsive::depuis($articles->first()->augmentedValue('featured_image')) !== null;
    $lienPublications = $publications_lien->value();
    $lienBandeau = $mobilisations_lien->value();
@endphp

@section('contenu')
{{-- BANDEAU PRINCIPAL (maquette B) : fond sombre, photos des mobilisations en noir et blanc estompées derrière le texte. --}}
<section class="sur-fond-sombre relative overflow-hidden bg-nuit text-white">
    {{-- Photos en décor (le texte porte le sens) : alt vide, masquées des lecteurs d'écran. --}}
    <div class="absolute inset-0 opacity-35" aria-hidden="true">
        @if ($photos->count() === 1)
            <x-image :image="$photos->first()" sizes="100vw" :prioritaire="true" alt="" class="size-full object-cover grayscale" />
        @else
            <div class="grid size-full auto-rows-fr grid-cols-2 md:grid-cols-12">
                @foreach ($photos as $photo)
                    <x-image :image="$photo" sizes="(min-width: 48rem) 34vw, 100vw" chargement="eager" alt="" class="size-full min-h-0 object-cover grayscale {{ $classesPhotos[$loop->index] }}" />
                @endforeach
            </div>
        @endif
    </div>
    <div class="conteneur relative flex flex-col gap-7 py-20 md:py-28">
        <h1 class="m-0 text-lg font-bold tracking-[0.08em] text-gris-300 uppercase md:text-[1.375rem]">{{ $title }}</h1>
        @if ($site['slogan'])
            <p class="m-0 max-w-6xl font-display text-[clamp(1.5rem,7.2vw,4.75rem)] leading-[1.04] font-black uppercase">
                @if ($sloganFin)
                    {{ $sloganDebut }},<br> <span class="text-fuchsia-300">{{ $sloganFin }}</span>
                @else
                    {{ $site['slogan'] }}
                @endif
            </p>
        @endif
        @if ($hero_boutons->value())
            <div class="mt-2 flex flex-wrap gap-3.5">
                @foreach ($hero_boutons->value() as $bouton)
                    <a href="{{ $bouton['lien'] }}" @class(['bouton bouton-grand', 'bouton-primaire' => $loop->first, 'bouton-contour-clair' => ! $loop->first])>{{ $bouton['texte'] }}</a>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- LES TROIS AXES : aplats de couleur, comme le ruban du logo --}}
@if ($site['axes'])
    <ul class="m-0 grid list-none grid-cols-1 p-0 text-center font-display text-xl font-black tracking-[0.04em] text-white uppercase {{ $colonnesAxes }} md:text-[1.625rem]">
        @foreach ($site['axes'] as $axe)
            <li class="px-3 py-5 md:py-6.5 {{ $aplatsAxes[$axe['couleur'] ?? 'fuchsia'] ?? 'bg-fuchsia-700' }}">{{ $axe['libelle'] }}</li>
        @endforeach
    </ul>
@endif

{{-- PRÉSENTATION --}}
@if ($presentation->value() || $phrase_forte->value())
    <section @if ($presentation_titre->value()) aria-labelledby="titre-presentation" @endif>
        <div class="conteneur grid gap-10 py-16 md:py-28 lg:grid-cols-[2fr_3fr] lg:gap-18">
            @if ($presentation_titre->value())
                {{-- Phrase longue : un cran plus petite sur mobile pour atteindre plus vite le texte. --}}
                <h2 id="titre-presentation" class="titre-section max-md:text-2xl">{{ $presentation_titre }}</h2>
            @endif
            <div class="flex max-w-[42.5rem] flex-col gap-4.5 text-[1.1875rem]">
                @include('partials.contenu', ['blocs' => $presentation])
                @if ($phrase_forte->value())
                    <p class="m-0 mt-2 self-start border-b-4 border-fuchsia-500 pb-1 font-display text-xl font-extrabold">{{ $phrase_forte }}</p>
                @endif
            </div>
        </div>
    </section>
@endif

{{-- ENGAGEMENTS : bandeau sombre, mots en grandes capitales --}}
@if ($engagements->value())
    <section class="sur-fond-sombre bg-nuit text-white" aria-labelledby="titre-engagements">
        <div class="conteneur py-16 md:py-20">
            <h2 id="titre-engagements" class="surtitre mb-8 text-gris-400 md:mb-9">{{ $engagements_titre }}</h2>
            <ul class="m-0 flex list-none flex-wrap gap-x-10 gap-y-4 p-0 font-display text-[clamp(1.5rem,5vw,2.5rem)] leading-[1.15] font-black uppercase">
                @foreach ($engagements->value() as $engagement)
                    <li class="{{ $couleursEngagements[$loop->index % 4] }}">
                        {{ $engagement['titre'] }}
                        @if (filled((string) ($engagement['texte'] ?? '')))
                            <span class="mt-1 block max-w-sm font-sans text-base leading-normal font-normal text-gris-300 normal-case">{{ $engagement['texte'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

{{-- COMPRENDRE LE COVID LONG --}}
<section aria-labelledby="titre-comprendre">
    <div class="conteneur grid items-center gap-12 py-16 md:grid-cols-[1fr_minmax(0,25rem)] md:py-24 lg:gap-16">
        <div class="flex flex-col gap-5">
            @if ($comprendre_surtitre->value())
                <p class="surtitre text-vert-700">{{ $comprendre_surtitre }}</p>
            @endif
            <h2 id="titre-comprendre" class="titre-section">{{ $comprendre_titre }}</h2>
            @if ($comprendre_accroche->value())
                <p class="m-0 max-w-[38.75rem] text-[1.1875rem]">{{ $comprendre_accroche }}</p>
            @endif
            @php($pagesComprendre = \App\Content\Support\Valeurs::liste($comprendre_liens))
            @if ($pagesComprendre->isNotEmpty())
                <ul class="m-0 mt-2 flex list-none flex-wrap gap-3.5 p-0">
                    @foreach ($pagesComprendre as $page)
                        <li><a href="{{ $page->url() }}" class="bouton bouton-sombre">{{ $page->get('title') }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
        <x-image :image="$escargot" sizes="(min-width: 48rem) 25rem, 80vw" class="mx-auto h-auto w-full max-w-sm max-md:row-start-1" />
    </div>
</section>

{{-- DERNIÈRES PUBLICATIONS (masquées tant qu'aucun article n'est publié) : la plus récente en grand si elle a une image,
     les suivantes en colonne ; sinon une grille de cartes égales. --}}
@if ($articles->isNotEmpty())
    <section class="bg-gris-100" aria-labelledby="titre-publications">
        <div class="conteneur py-16 md:py-24">
            <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
                <h2 id="titre-publications" class="titre-section uppercase">{{ $publications_titre }}</h2>
                @if ($lienPublications && $publications_lien_texte->value())
                    <a href="{{ $lienPublications->url() }}" class="inline-flex items-center gap-2 font-display font-extrabold text-encre uppercase hover:text-fuchsia-700">
                        {{ $publications_lien_texte }} <x-icone nom="fleche" taille="20" />
                    </a>
                @endif
            </div>
            @if (! $aLaUne)
                <ul class="m-0 grid list-none gap-7 p-0 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($articles as $article)
                        <li class="flex"><x-carte-article :article="$article" /></li>
                    @endforeach
                </ul>
            @else
                <ul class="m-0 grid list-none gap-7 p-0 lg:grid-cols-[2fr_1fr]">
                    <li class="flex"><x-carte-article :article="$articles->first()" :une="true" /></li>
                    @if ($articles->count() > 1)
                        <li>
                            <ul class="m-0 grid list-none gap-7 p-0 sm:grid-cols-2 lg:grid-cols-1">
                                @foreach ($articles->skip(1) as $article)
                                    <li class="flex"><x-carte-article :article="$article" :compacte="true" /></li>
                                @endforeach
                            </ul>
                        </li>
                    @endif
                </ul>
            @endif
        </div>
    </section>
@endif

{{-- BANDEAU FINAL : aplat fuchsia (blanc dessus 4,64, en très gros caractères) --}}
@if ($mobilisations_titre->value())
    <section class="sur-fond-sombre bg-fuchsia-500 text-white">
        <div class="conteneur flex flex-wrap items-center justify-between gap-8 py-16 md:py-20">
            <p class="m-0 max-w-4xl flex-[1_1_36rem] font-display text-[clamp(1.5rem,4.5vw,2.75rem)] leading-[1.1] font-black uppercase">{{ $mobilisations_titre }}</p>
            @if ($lienBandeau)
                <a href="{{ $lienBandeau->url() }}" class="bouton bouton-sombre bouton-grand">{{ $lienBandeau->get('title') }}</a>
            @endif
        </div>
    </section>
@endif
@endsection
