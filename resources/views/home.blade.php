@extends('layout')

@section('contenu')
<h1>{{ $title }}</h1>
<p>{{ $association->slogan }}</p>
<ul>
    @foreach ($association->axes as $axe)
        <li data-couleur="{{ $axe['couleur'] }}">{{ $axe['libelle'] }}</li>
    @endforeach
</ul>
@foreach ($hero_boutons as $bouton)
    <a href="{{ $bouton['lien'] }}">{{ $bouton['texte'] }}</a>
@endforeach

@include('partials.contenu', ['blocs' => $presentation])
<p><strong>{{ $phrase_forte }}</strong></p>

<h2>{{ $engagements_titre }}</h2>
<ul>
    @foreach ($engagements as $engagement)
        <li>{{ $engagement['titre'] }}</li>
    @endforeach
</ul>

<h2>{{ $comprendre_titre }}</h2>
<p>{{ $comprendre_accroche }}</p>
@foreach ($comprendre_liens as $lien)
    <a href="{{ $lien->url }}">{{ $lien->title }}</a>
@endforeach

<h2>{{ $publications_titre }}</h2>
@include('partials.liste-articles', ['articles' => \Statamic\Facades\Entry::query()
    ->where('collection', 'articles')->whereStatus('published')
    ->orderByDesc('date')->limit($publications_nombre->value() ?? 3)->get()])

<h2>{{ $mobilisations_titre }}</h2>
@if ($lien = $mobilisations_lien->value())
    <a href="{{ $lien->url }}">{{ $lien->title }}</a>
@endif
@endsection
