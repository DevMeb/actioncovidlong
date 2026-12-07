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
    }
@endphp

@section('contenu')
@include('partials.page.en-tete')

@php
    // Rendu du contenu d'abord : le sommaire se construit à partir de ses intertitres.
    $html = view('partials.contenu', ['blocs' => $content, 'sommaire' => $sommaire])->render();
@endphp

@if (trim(strip_tags($html)) !== '' || $sommaire->estUtile())
    <div class="conteneur grid gap-12 py-12 md:py-16 lg:grid-cols-[16rem_1fr]">
        @if ($sommaire->estUtile())
            @include('partials.page.sommaire', ['sommaire' => $sommaire])
        @endif
        <div @class(['lg:col-start-2' => true])>{!! $html !!}</div>
    </div>
@endif

@if ($sousPages->isNotEmpty())
    <section class="conteneur pb-16" aria-label="Pages de cette rubrique">
        <ul class="m-0 grid list-none gap-5 p-0 md:grid-cols-2">
            @foreach ($sousPages as $sousPage)
                <li>
                    <a href="{{ $sousPage->url() }}" class="carte flex h-full flex-col gap-2 p-7 text-encre no-underline transition-colors hover:border-fuchsia-700">
                        <span class="flex items-center justify-between gap-3 font-display text-xl font-bold">{{ $sousPage->get('title') }} <x-icone nom="fleche" class="text-fuchsia-700" /></span>
                        @if ($sousPage->get('intro'))
                            <span class="text-gris-700">{{ $sousPage->get('intro') }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if ($avecArticles)
    <div class="border-t border-gris-200">
        @include('partials.liste-articles', [
            'articles' => $articles,
            'types' => $types,
            'typeActif' => $typeActif,
            'titreListe' => 'Publications : '.$terme->title(),
            'idListe' => 'publications',
        ])
    </div>
@endif
@endsection
