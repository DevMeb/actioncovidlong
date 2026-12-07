@extends('layout')

@section('contenu')
<h1>{{ $title }}</h1>
<s:nav:collection:pages include_home="true">
    <a href="{{ $url }}">{{ $title }}</a><br>
</s:nav:collection:pages>
@endsection
