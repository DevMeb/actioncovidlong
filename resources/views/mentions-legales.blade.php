@extends('layout')

@section('contenu')
<h1>{{ $title }}</h1>
<dl>
    <dt>Association</dt><dd>{{ $association->nom }}</dd>
    <dt>Siège</dt><dd>{{ $association->adresse }}</dd>
    <dt>RNA</dt><dd>{{ $association->rna }}</dd>
    <dt>Responsable de la publication</dt><dd>{{ $association->responsable_publication }}</dd>
    <dt>Hébergeur</dt><dd>{{ $association->hebergeur }}</dd>
</dl>
@include('partials.contenu', ['blocs' => $content])
@endsection
