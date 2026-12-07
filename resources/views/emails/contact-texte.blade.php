Nouveau message reçu depuis le formulaire de contact du site, le {{ $date->timezone('Europe/Paris')->translatedFormat('j F Y à H\hi') }}.
Pour répondre, utilisez simplement « Répondre ».

@foreach ($fields as $champ)
@include('emails.partials.valeur', ['champ' => $champ, 'html' => false])
@endforeach
