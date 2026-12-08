@extends('layout')

@section('titre-page', 'Page introuvable')

@section('contenu')
@php($escargot = \App\Content\Support\ImageResponsive::marque('escargot', [480, 960], 960, 948, ''))
<div class="conteneur grid items-center gap-12 py-16 md:grid-cols-[minmax(0,22rem)_1fr] md:py-24">
    <x-image :image="$escargot" sizes="(min-width: 48rem) 22rem, 70vw" class="mx-auto h-auto w-full max-w-xs" />
    <div class="flex flex-col gap-5">
        {{-- Sceau au ruban (LOGO.md) --}}
        <img src="{{ Vite::asset('resources/brand/logo-acl-sceau.svg') }}" width="112" height="112" class="size-24 md:size-28"
             alt="Action Covid Long – Les Oubliés du Covid">
        <p class="surtitre text-fuchsia-700">Erreur 404</p>
        <h1 class="m-0 text-[2rem] font-extrabold md:text-5xl">Page introuvable</h1>
        <p class="m-0 max-w-xl text-xl text-gris-700">Cette page n’existe pas ou a été déplacée. Prenez votre temps : vous pouvez repartir de l’accueil ou consulter le plan du site.</p>
        <p class="m-0 flex flex-wrap gap-3">
            <a href="/" class="bouton bouton-sombre bouton-grand">Retour à l’accueil</a>
            <a href="/plan-du-site" class="bouton bouton-contour bouton-grand">Plan du site</a>
        </p>
    </div>
</div>
@endsection
