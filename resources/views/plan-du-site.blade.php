@extends('layout')

@section('contenu')
@include('partials.page.en-tete')
<div class="conteneur grid gap-12 py-12 md:grid-cols-2 md:py-16">
    <nav aria-labelledby="plan-rubriques">
        <h2 id="plan-rubriques" class="mb-4 text-2xl font-extrabold">Rubriques</h2>
        <ul class="texte-riche">
            @foreach ($site['menu'] as $lien)
                <li>
                    <a href="{{ $lien['url'] }}">{{ $lien['titre'] }}</a>
                    @if ($lien['enfants'])
                        <ul>
                            @foreach ($lien['enfants'] as $enfant)
                                <li>
                                    <a href="{{ $enfant['url'] }}">{{ $enfant['titre'] }}</a>
                                    @if ($enfant['enfants'])
                                        <ul>
                                            @foreach ($enfant['enfants'] as $page)
                                                <li><a href="{{ $page['url'] }}">{{ $page['titre'] }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
            @foreach ($site['boutons'] as $lien)
                <li><a href="{{ $lien['url'] }}">{{ $lien['titre'] }}</a></li>
            @endforeach
        </ul>
    </nav>
    <nav aria-labelledby="plan-infos">
        <h2 id="plan-infos" class="mb-4 text-2xl font-extrabold">Informations</h2>
        <ul class="texte-riche">
            @foreach ($site['pied_de_page'] as $lien)
                <li><a href="{{ $lien['url'] }}">{{ $lien['titre'] }}</a></li>
            @endforeach
            <li><a href="/feed">Flux RSS des articles</a></li>
        </ul>
    </nav>
</div>
@endsection
