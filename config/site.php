<?php

return [

    /*
    | Indexation par les moteurs de recherche.
    | false tant que le site n'est pas ouvert au public (recette avec l'association) :
    | robots.txt refuse tout, et chaque page envoie « X-Robots-Tag: noindex, nofollow ».
    | Passer à true à l'annonce publique (docs/technique.md §6).
    */
    'indexable' => (bool) env('SITE_INDEXABLE', true),

    /*
    | Durée de conservation des messages du formulaire de contact, en mois.
    | Doit rester égale à celle de la politique de confidentialité (« 12 mois »).
    | La commande formulaires:purger supprime chaque nuit les messages plus anciens.
    */
    'conservation_messages_mois' => 12,

    /*
    | Anciennes adresses des pages et des articles (adresse => identifiant de l'entrée), notées quand
    | l'adresse (slug) d'une entrée change dans l'admin. Une visite sur une ancienne adresse est redirigée
    | (301) vers l'adresse actuelle. Fichier dans content/ : volume de production, sauvegardé chaque nuit.
    */
    'redirections' => env('SITE_REDIRECTIONS', base_path('content/redirections.yaml')),

    /*
    | « Mot de passe oublié » de l'admin (et du site public). Coupé le 11/12/2026 à la demande de Mehdi, le
    | temps de tester la réinitialisation avec l'association : lien masqué sur la page de connexion et
    | adresses de réinitialisation en 404. Pour le rétablir : SITE_REINITIALISATION_MOT_DE_PASSE=true.
    */
    'reinitialisation_mot_de_passe' => (bool) env('SITE_REINITIALISATION_MOT_DE_PASSE', false),

];
