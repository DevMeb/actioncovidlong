<?php

return [

    /*
    | Indexation par les moteurs de recherche.
    | false sur l'adresse provisoire (sous-domaine de devmeb.com) : robots.txt
    | refuse tout, et chaque page envoie « X-Robots-Tag: noindex, nofollow ».
    | Passer à true une fois le site sur actioncovidlong.fr.
    */
    'indexable' => (bool) env('SITE_INDEXABLE', true),

    /*
    | Durée de conservation des messages du formulaire de contact, en mois.
    | Doit rester égale à celle de la politique de confidentialité (« 12 mois »).
    | La commande formulaires:purger supprime chaque nuit les messages plus anciens.
    */
    'conservation_messages_mois' => 12,

];
