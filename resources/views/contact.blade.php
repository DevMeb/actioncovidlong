@extends('layout')

@section('contenu')
<h1>{{ $title }}</h1>
@if ($intro->value())
    <p>{{ $intro }}</p>
@endif
@include('partials.contenu', ['blocs' => $content])

<s:form:create in="contact" :redirect="$url.'#confirmation'" :error_redirect="$url.'#erreurs'" attr:novalidate="true"
               attr:aria-labelledby="titre-formulaire">
    <h2 id="titre-formulaire" class="sr-only">Formulaire de contact</h2>

    @if ($success)
        {{-- Annonce et prise de focus après l'envoi (lecteurs d'écran, clavier). --}}
        <div id="confirmation" role="status" tabindex="-1" x-data x-init="$el.focus()">
            <p>{{ $message_confirmation }}</p>
        </div>
    @endif

    @if (! empty($error))
        <div id="erreurs" role="alert" tabindex="-1" x-data x-init="$el.focus()">
            <p>Le message n’a pas été envoyé. Merci de corriger :</p>
            <ul>
                @foreach ($fields as $field)
                    @if ($field['error'])
                        <li><a href="#{{ $field['type'] === 'checkboxes' ? $field['id'].'-'.array_key_first($field['options']) : $field['id'] }}">{{ $field['display'] }} : {{ $field['error'] }}</a></li>
                    @endif
                @endforeach
            </ul>
        </div>
    @endif

    @foreach ($fields as $field)
        @include('partials.formulaire.champ', ['champ' => $field])
    @endforeach

    {{-- Pot de miel : invisible pour les personnes, rempli par les robots. --}}
    <div class="sr-only" aria-hidden="true">
        <label for="contact-{{ $honeypot }}">Laissez ce champ vide</label>
        <input type="text" id="contact-{{ $honeypot }}" name="{{ $honeypot }}" value="" tabindex="-1" autocomplete="off">
    </div>

    <div>{!! $mention_donnees !!}</div>
    <button type="submit">{{ $bouton_envoi }}</button>
</s:form:create>

<h2>Nous écrire directement</h2>
@include('partials.coordonnees')
@endsection
