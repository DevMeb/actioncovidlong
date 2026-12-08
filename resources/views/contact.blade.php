@extends('layout')

@section('contenu')
@include('partials.page.en-tete')

<div class="conteneur grid gap-12 py-12 md:py-16 lg:grid-cols-[3fr_2fr] lg:gap-16">
    <div>
        @php($html = view('partials.contenu', ['blocs' => $content])->render())
        @if (trim(strip_tags($html)) !== '')
            <div class="mb-10">{!! $html !!}</div>
        @endif

        <s:form:create in="contact" :redirect="$url.'#confirmation'" :error_redirect="$url.'#erreurs'" attr:novalidate="true"
                       attr:aria-labelledby="titre-formulaire" attr:class="flex flex-col gap-6">
            <h2 id="titre-formulaire" class="sr-only">Formulaire de contact</h2>

            @if ($success)
                {{-- Annonce et prise de focus après l'envoi (lecteurs d'écran, clavier). --}}
                <div id="confirmation" role="status" tabindex="-1" x-data x-init="$el.focus()"
                     class="rounded-carte border-t-6 border-vert-500 bg-vert-100 p-6 text-lg font-bold text-vert-700">
                    <p class="m-0">{{ $message_confirmation }}</p>
                </div>
            @endif

            @if (! empty($error))
                <div id="erreurs" role="alert" tabindex="-1" x-data x-init="$el.focus()"
                     class="rounded-carte border-t-6 border-fuchsia-700 bg-fuchsia-50 p-6">
                    <p class="m-0 mb-2 font-bold text-fuchsia-700">Le message n’a pas été envoyé. Merci de corriger :</p>
                    <ul class="m-0 list-disc pl-6">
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

            <div class="text-base text-gris-700 [&_a]:underline [&_p]:m-0">{!! $mention_donnees !!}</div>
            <p class="m-0"><button type="submit" class="bouton bouton-primaire bouton-grand">{{ $bouton_envoi }}</button></p>
        </s:form:create>
    </div>

    <aside aria-labelledby="titre-coordonnees" class="self-start rounded-carte bg-fuchsia-50 p-8">
        <h2 id="titre-coordonnees" class="mb-4 text-2xl font-extrabold">Nous écrire directement</h2>
        @include('partials.coordonnees')
    </aside>
</div>
@endsection
