{{--
    Champs du formulaire de contact, dans l'ordre de la conversation : le sujet, le message, puis l'identité.
    (Le formulaire Statamic garde son propre ordre pour l'e-mail reçu par l'association.)
    Paramètre : $champsDuFormulaire ($fields de la balise du formulaire). Textes d'aide : champs de la page Contact.
--}}
@php
    $ordre = ['objet', 'message', 'nom', 'email'];
    $aideMessage = (string) ($aide_message ?? '');
    $question = (string) ($question_objet ?? '');
    $explications = [];
    foreach (['information', 'temoignage', 'presse', 'partenariat', 'autre'] as $cle) {
        $explications[$cle] = (string) (${'objet_'.$cle} ?? '');
    }
    $explications = array_filter($explications);
    $champs = collect($champsDuFormulaire)
        ->sortBy(fn ($champ) => ($rang = array_search($champ['handle'], $ordre, true)) === false ? 99 : $rang)
        ->map(fn ($champ) => match (true) {
            $champ['handle'] === 'message' && $aideMessage !== '' => array_merge($champ, ['instructions' => $aideMessage]),
            // Sur la page, l'objet est posé comme une question ; l'e-mail reçu garde le libellé du formulaire.
            $champ['handle'] === 'objet' && $question !== '' => array_merge($champ, ['display' => $question]),
            default => $champ,
        });
@endphp
@foreach ($champs as $champ)
    @include('partials.formulaire.champ', ['champ' => $champ, 'explications' => $explications])
    @if ($champ['handle'] === 'message')
        <p class="-mt-5.5 mb-0 flex flex-wrap gap-x-4 gap-y-1 text-[0.9375rem] text-gris-600">
            <span>Brouillon gardé sur cet appareil jusqu’à l’envoi.</span>
            <button type="button" class="cursor-pointer text-bleu-700 underline hover:text-bleu-800" @click="effacer()">Effacer le brouillon</button>
        </p>
    @endif
@endforeach
