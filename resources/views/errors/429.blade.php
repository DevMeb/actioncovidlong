@extends('layout')

@section('titre-page', 'Trop d’envois')

@section('contenu')
<div class="conteneur py-16 md:py-24">
    <h1 class="m-0 text-[2rem] font-extrabold md:text-5xl">Trop d’envois en peu de temps</h1>
    <p class="mt-5 max-w-xl text-xl text-gris-700">Pour nous protéger des envois automatiques, le nombre de messages est limité. Merci de patienter quelques minutes avant de réessayer.</p>
    <p class="mt-8"><a href="/contact" class="bouton bouton-sombre bouton-grand">Revenir à la page Contact</a></p>
</div>
@endsection
