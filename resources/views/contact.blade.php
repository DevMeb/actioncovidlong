@extends('layout')

@section('contenu')
<h1>{{ $title }}</h1>
@include('partials.contenu', ['blocs' => $content])
<s:form:create in="contact">
    @if ($success)
        <p role="status">Merci, votre message a bien été envoyé.</p>
    @endif
    @foreach ($errors as $erreur)
        <p role="alert">{{ $erreur }}</p>
    @endforeach
    @foreach ($fields as $field)
        <div>
            <label for="{{ $field['id'] ?? $field['handle'] }}">{{ $field['display'] }}</label>
            {!! $field['field'] !!}
        </div>
    @endforeach
    <input type="text" name="{{ $honeypot }}" tabindex="-1" autocomplete="off" hidden>
    <button type="submit">Envoyer</button>
</s:form:create>
@endsection
