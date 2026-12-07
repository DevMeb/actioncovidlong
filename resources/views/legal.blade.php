@extends('layout')

@section('contenu')
<h1>{{ $title }}</h1>
{!! app(\App\Content\Support\VariablesGlobales::class)->remplacer($content->value()) !!}
@endsection
