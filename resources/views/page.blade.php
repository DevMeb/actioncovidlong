@extends('layout')

@section('contenu')
<h1>{{ $title }}</h1>
@if ($intro->value())
    <p>{{ $intro }}</p>
@endif
@include('partials.contenu', ['blocs' => $content])

@if ($show_articles->value() && $rubrique->value())
    <h2>Articles : {{ $rubrique->value()->title }}</h2>
    @include('partials.liste-articles', ['articles' => \Statamic\Facades\Entry::query()
        ->where('collection', 'articles')->whereStatus('published')
        ->whereTaxonomy('rubriques::'.$rubrique->value()->slug())
        ->orderByDesc('date')->get()])
@endif
@endsection
