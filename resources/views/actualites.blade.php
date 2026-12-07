@extends('layout')

@section('contenu')
<h1>{{ $title }}</h1>
@include('partials.contenu', ['blocs' => $content])
<h2>Derniers articles</h2>
@include('partials.liste-articles', ['articles' => \Statamic\Facades\Entry::query()
    ->where('collection', 'articles')->whereStatus('published')->orderByDesc('date')->limit(12)->get()])
<h2>Ressources</h2>
<ul>
    @foreach (\Statamic\Facades\Entry::query()->where('collection', 'ressources')->whereStatus('published')->orderByDesc('date')->get() as $ressource)
        <li>{{ $ressource->title }} ({{ $ressource->kind?->label() }})</li>
    @endforeach
</ul>
@endsection
