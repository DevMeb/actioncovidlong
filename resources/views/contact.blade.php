@extends('layout')

@php
    // Réussite de l'envoi lue dans la session (la variable $success n'existe que dans la balise du formulaire).
    $envoye = filled(session('form.contact.success'));
    $lienSuite = ($confirmation_lien ?? null) instanceof \Statamic\Fields\Value ? $confirmation_lien->value() : null;
    $lienSuite = $lienSuite instanceof \Illuminate\Support\Collection ? $lienSuite->first() : $lienSuite;
@endphp

@section('contenu')
@include('partials.page.en-tete')

<div class="conteneur grid gap-12 py-12 md:py-16 lg:grid-cols-[minmax(0,7fr)_minmax(0,4fr)] lg:gap-22">
    <div class="max-w-180">
        @if ($envoye)
            {{-- Après l'envoi : le formulaire laisse place à la confirmation (annoncée et focalisée). --}}
            <div id="confirmation" role="status" tabindex="-1" x-data x-init="$el.focus(); try { localStorage.removeItem('acl-contact-brouillon') } catch (e) {}"
                 class="flex flex-col gap-4 focus:outline-none">
                <span aria-hidden="true" class="flex size-13 items-center justify-center rounded-full bg-vert-700">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>
                </span>
                @if (filled((string) ($confirmation_titre ?? '')))
                    <h2 class="m-0 text-3xl font-black">{{ $confirmation_titre }}</h2>
                @endif
                <p class="m-0 text-xl leading-normal">{{ $message_confirmation }}</p>
                @if (filled((string) ($confirmation_suite ?? '')))
                    <p class="m-0 text-[1.0625rem] text-gris-700">{{ $confirmation_suite }}</p>
                @endif
                <p class="m-0 mt-2 flex flex-wrap gap-3">
                    <a href="/" class="bouton bouton-sombre">Retour à l’accueil</a>
                    @if ($lienSuite)
                        <a href="{{ $lienSuite->url() }}" class="bouton bouton-contour">{{ $lienSuite->get('title') }}</a>
                    @endif
                </p>
            </div>
        @else
            @php
                $html = view('partials.contenu', ['blocs' => $content])->render();
            @endphp
            @if (trim(strip_tags($html)) !== '')
                <div class="mb-10">{!! $html !!}</div>
            @endif

            {{-- Avis médical et urgence : avant le formulaire sur téléphone (dans la colonne de droite sur grand écran). --}}
            <div class="mb-10 lg:hidden">@include('partials.contact.urgence')</div>

            {{-- Brouillon (sujet choisi et message) gardé sur l'appareil jusqu'à l'envoi : localStorage, effacé après l'envoi ou à la demande. --}}
            <div x-data="{
                    envoi: false,
                    cle: 'acl-contact-brouillon',
                    init() {
                        try {
                            const b = JSON.parse(localStorage.getItem(this.cle) || 'null');
                            if (! b || ! this.$refs.message) return;
                            if (! this.$refs.message.value) this.$refs.message.value = b.message || '';
                            const choix = this.$root.querySelector('input[name=objet][value=\'' + b.objet + '\']');
                            if (choix && ! this.$root.querySelector('input[name=objet]:checked')) choix.checked = true;
                        } catch (e) {}
                    },
                    garder() {
                        try {
                            const objet = this.$root.querySelector('input[name=objet]:checked');
                            localStorage.setItem(this.cle, JSON.stringify({ message: this.$refs.message.value, objet: objet ? objet.value : null }));
                        } catch (e) {}
                    },
                    effacer() { try { localStorage.removeItem(this.cle) } catch (e) {} this.$refs.message.value = ''; this.$refs.message.focus() },
                 }" @submit="envoi = true">
            <s:form:create in="contact" :redirect="$url.'#confirmation'" :error_redirect="$url.'#erreurs'" attr:novalidate="true"
                           attr:aria-labelledby="titre-formulaire" attr:class="flex flex-col gap-7.5">
                <h2 id="titre-formulaire" class="sr-only">Formulaire de contact</h2>


                @if (! empty($error))
                    <div id="erreurs" role="alert" tabindex="-1" x-data x-init="$el.focus()"
                         class="rounded-carte border-t-6 border-fuchsia-700 bg-fuchsia-50 p-6">
                        <p class="m-0 mb-2 font-bold text-fuchsia-700">Le message n’est pas parti. Il reste à compléter :</p>
                        <ul class="m-0 list-disc pl-6">
                            @foreach ($fields as $field)
                                @if ($field['error'])
                                    <li><a href="#{{ in_array($field['type'], ['checkboxes', 'radio'], true) ? $field['id'].'-'.array_key_first($field['options']) : $field['id'] }}">{{ $field['display'] }} : {{ $field['error'] }}</a></li>
                                @endif
                            @endforeach
                        </ul>
                        <p class="m-0 mt-3 text-base text-gris-700">Votre message est conservé : rien n’est à réécrire.</p>
                    </div>
                @endif

                @if (filled((string) ($champs_requis ?? '')))
                    <p class="m-0 text-base text-gris-600">{{ $champs_requis }}</p>
                @endif

                @include('partials.contact.champs', ['champsDuFormulaire' => $fields])

                {{-- Pot de miel : invisible pour les personnes, rempli par les robots. --}}
                <div class="sr-only" aria-hidden="true">
                    <label for="contact-{{ $honeypot }}">Laissez ce champ vide</label>
                    <input type="text" id="contact-{{ $honeypot }}" name="{{ $honeypot }}" value="" tabindex="-1" autocomplete="off">
                </div>

                <div class="text-base text-gris-700 [&_a]:underline [&_p]:m-0">{!! $mention_donnees !!}</div>
                <p class="m-0">
                    {{-- Une fois cliqué, le bouton ne peut plus renvoyer le même message. --}}
                    <button type="submit" class="bouton bouton-primaire bouton-grand" :disabled="envoi" :aria-disabled="envoi.toString()">
                        <span x-show="! envoi">{{ $bouton_envoi }}</span>
                        <span x-show="envoi" x-cloak class="inline-flex items-center gap-3">
                            <svg class="animate-spin motion-reduce:animate-none" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M21 12a9 9 0 1 1-9-9" stroke-linecap="round"/></svg>
                            Envoi en cours…
                        </span>
                    </button>
                </p>
            </s:form:create>
            </div>
        @endif
    </div>

    @include('partials.contact.avant-d-ecrire')
</div>
@endsection
