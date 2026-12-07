{{-- Notification envoyée à l'association à chaque message du formulaire de contact. --}}
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><title>{{ $email_config['subject'] ?? 'Message du site' }}</title></head>
<body style="font-family: Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #1a1a1a;">
    <p>Nouveau message reçu depuis le formulaire de contact du site, le {{ $date->timezone('Europe/Paris')->translatedFormat('j F Y à H\hi') }}.</p>
    <p>Pour répondre, utilisez simplement « Répondre » : la réponse partira vers l’adresse de l’expéditeur.</p>
    <table cellpadding="6" style="border-collapse: collapse;">
        @foreach ($fields as $champ)
            @include('emails.partials.valeur', ['champ' => $champ, 'html' => true])
        @endforeach
    </table>
</body>
</html>
