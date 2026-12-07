@extends('layout')

@section('contenu')
<article>
    <h1>{{ $title }}</h1>
    <p>{{ $type->label() }} – {{ $date->translatedFormat('j F Y') }}</p>
    <ul>
        @foreach ($rubriques as $terme)
            <li>{{ $terme->title }}</li>
        @endforeach
    </ul>
    <p><strong>{{ $excerpt }}</strong></p>
    @include('partials.contenu', ['blocs' => $content])
    @foreach ($documents as $document)
        <a href="{{ $document->url }}">{{ $document->basename }}</a>
    @endforeach
    <p>{{ $avertissement_medical->texte }}</p>
</article>
@endsection
