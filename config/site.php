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

];
