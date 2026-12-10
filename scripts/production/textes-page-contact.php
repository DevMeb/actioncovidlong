<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/textes-page-contact.php
// Script à usage unique (10/12/2026) : textes proposés pour la nouvelle page Contact (à valider par l'association).
// Ne remplit que les champs vides : un texte déjà saisi dans l'admin n'est jamais écrasé.
use Illuminate\Contracts\Console\Kernel;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$page = Entry::query()->where('collection', 'pages')->where('slug', 'contact')->first();
if (! $page) {
    exit("ARRÊT, rien n'a été modifié : page Contact introuvable\n");
}

$textes = [
    'intro' => "Une question, un témoignage, une proposition ? Écrivez-nous : c'est une personne de l'association qui vous lit et vous répond.",
    'champs_requis' => 'Tous les champs sont nécessaires pour vous répondre.',
    'question_objet' => 'De quoi voulez-vous nous parler ?',
    'objet_information' => 'Sur la maladie, vos droits, nos actions ou nos documents.',
    'objet_temoignage' => "Raconter ce que vous vivez. Votre récit n'est jamais publié sans votre accord.",
    'objet_presse' => 'Interview, reportage, demande de contacts.',
    'objet_partenariat' => 'Associations, soignants, chercheurs, institutions.',
    'objet_autre' => 'Tout le reste : nous lisons chaque message.',
    'aide_message' => 'Écrivez à votre rythme, en plusieurs fois si besoin : quelques lignes suffisent.',
    'avant_titre' => "Avant d'écrire",
    'urgence_titre' => "Nous ne pouvons pas donner d'avis médical.",
    'urgence_texte' => "En cas d'urgence, appelez le 15 (SAMU) ou le 112.",
    'delai_titre' => 'Une équipe de bénévoles',
    'delai_texte' => "Chaque message est lu par une personne de l'association. Nous répondons [délai à préciser par l'association].",
    'email_titre' => "Vous préférez l'e-mail ?",
    'reseaux_titre' => 'Nous suivre',
    'confirmation_titre' => 'Message envoyé',
    'confirmation_suite' => "La réponse arrivera à l'adresse e-mail que vous avez indiquée. Pensez à regarder aussi vos courriers indésirables.",
    'confirmation_lien' => ['dfd5d5d0-a6ed-475f-834a-c558a2da7c1e'],
];

$remplis = [];
foreach ($textes as $champ => $valeur) {
    if (blank($page->get($champ))) {
        $page->set($champ, $valeur);
        $remplis[] = $champ;
    }
}
$page->save();

echo 'Page Contact : '.count($remplis).' champ(s) rempli(s) sur '.count($textes)." (les champs déjà saisis sont gardés)\n";
