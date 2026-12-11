{{--
    Logo complet de l'association (lettres ACL, bombe, nom et slogan : LOGO.md), sur fond clair uniquement.
    Le slogan devient illisible sous ~300 px de large : sur les écrans étroits, la version sans slogan.
--}}
<picture>
    <source media="(min-width: 24rem)" srcset="{{ Vite::asset('resources/brand/logo-acl.svg') }}" width="960" height="690">
    <img src="{{ Vite::asset('resources/brand/logo-acl-sans-slogan.svg') }}" width="960" height="630"
         {{ $attributes->merge(['class' => 'h-auto']) }} alt="Action Covid Long – Les Oubliés du Covid">
</picture>
