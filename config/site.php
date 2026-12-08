<?php

return [

    /*
    | Indexation par les moteurs de recherche.
    | false sur l'adresse provisoire (sous-domaine de devmeb.com) : robots.txt
    | refuse tout, et chaque page envoie « X-Robots-Tag: noindex, nofollow ».
    | Passer à true une fois le site sur actioncovidlong.fr.
    */
    'indexable' => (bool) env('SITE_INDEXABLE', true),

];
