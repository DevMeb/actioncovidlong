@extends('layout')

@php
    $entreePage = \Statamic\Facades\Entry::find((string) $id);
    $sommaire = new \App\Content\Support\Sommaire;
    $sousPages = $entreePage?->page()?->pages()->all()->map(fn ($p) => $p->entry())->filter(fn ($e) => $e?->published())->values() ?? collect();
    $terme = $rubrique->value();
    $avecArticles = $terme && $show_articles->value();
    if ($avecArticles) {
        $types = \App\Content\Listes::typesPresents($terme->slug());
        $typeActif = $types->has(request('type')) ? request('type') : null;
        $articles = \App\Content\Listes::articles($terme->slug(), $typeActif);
        // Page parente avec sous-pages et aucune publication : pas de liste vide (« Aucune publication… ») sous les cartes.
        $avecArticles = ! ($sousPages->isNotEmpty() && ! $typeActif && $articles->total() === 0);
    }
@endphp

@section('contenu')
@include('partials.page.en-tete')

@php
    // Rendu du contenu d'abord : le sommaire se construit à partir de ses intertitres.
    $html = view('partials.contenu', ['blocs' => $content, 'sommaire' => $sommaire])->render();
    $sources = $entreePage ? trim(view('partials.sources', ['entree' => $entreePage])->render()) : '';
    // Page parente : introduction, puis les cartes des sous-pages ; ses sources viennent après les cartes.
    $sourcesApresCartes = $sousPages->isNotEmpty() ? $sources : '';
    $sources = $sousPages->isNotEmpty() ? '' : $sources;
@endphp

@if (trim(strip_tags($html)) !== '' || $sommaire->estUtile() || $sources !== '')
    <div class="conteneur grid gap-12 py-12 md:py-16 lg:grid-cols-[16rem_1fr]">
        @if ($sommaire->estUtile())
            @include('partials.page.sommaire', ['sommaire' => $sommaire])
        @endif
        <div class="min-w-0 lg:col-start-2">{!! $html !!}{!! $sources !!}</div>
    </div>
@endif

@if ($sousPages->isNotEmpty())
    {{-- Sous-pages : cartes blanches sur bandeau gris, filet de couleur tournant (fuchsia, bleu, vert). --}}
    @php($filets = ['border-t-fuchsia-500', 'border-t-bleu-500', 'border-t-vert-500'])
    <section class="bg-gris-100" aria-label="Pages de cette rubrique">
        <div class="conteneur py-12 md:py-16">
            <ul class="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
                @foreach ($sousPages as $sousPage)
                    <li>
                        <a href="{{ $sousPage->url() }}" class="carte flex h-full flex-col gap-2 border-t-6 p-7 text-encre no-underline transition-shadow hover:shadow-lg {{ $filets[$loop->index % 3] }}">
                            <span class="flex items-center justify-between gap-3 font-display text-xl leading-tight font-black uppercase">{{ $sousPage->get('title') }} <x-icone nom="fleche" class="text-fuchsia-700" /></span>
                            @if ($sousPage->get('intro'))
                                <span class="text-gris-700">{{ $sousPage->get('intro') }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

@if ($sourcesApresCartes !== '')
    <div class="conteneur pb-12 md:pb-16 [&>section]:mt-12">{!! $sourcesApresCartes !!}</div>
@endif

@if ($avecArticles)
    @include('partials.liste-articles', [
        'articles' => $articles,
        'types' => $types,
        'typeActif' => $typeActif,
        'titreListe' => 'Publications : '.$terme->title(),
        'idListe' => 'publications',
    ])
@endif

@include('partials.page.conclusion')
@endsection
