@extends('layout')

@section('contenu')
@include('partials.page.en-tete')
<div class="conteneur py-12 md:py-16">
    @include('partials.contenu', ['blocs' => $content, 'variables' => true])
</div>
@endsection
