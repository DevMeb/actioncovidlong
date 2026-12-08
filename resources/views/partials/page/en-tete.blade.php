{{-- En-tête des pages intérieures : fil d'Ariane, titre, chapô, image principale. --}}
@php
    $entreeCourante = isset($id) ? \Statamic\Facades\Entry::find((string) $id) : null;
    $imagePrincipale = \App\Content\Support\ImageResponsive::depuis($hero_image ?? null);
@endphp
@php($avecSceau = \Statamic\View\Blade\value($afficher_sceau ?? false))
<div class="border-b border-gris-200 bg-gris-50">
    <div @class(['conteneur py-10 md:py-14', 'flex flex-col-reverse gap-8 md:flex-row md:items-center md:justify-between' => $avecSceau])>
        <div>
            <x-fil-ariane :etapes="\App\Content\FilAriane::pour($entreeCourante)" class="mb-6" />
            <h1 class="m-0 max-w-4xl text-[2rem] font-extrabold md:text-5xl">{{ $title }}</h1>
            <div class="filet-tricolore mt-6" aria-hidden="true"></div>
            @if (filled((string) ($intro ?? '')))
                <p class="mt-6 mb-0 max-w-3xl text-xl leading-normal text-gris-700 md:text-[1.375rem]">{{ $intro }}</p>
            @endif
        </div>
        @if ($avecSceau)
            {{-- Sceau au ruban (LOGO.md) : marge libre ≥ 1/10 du diamètre, jamais sous 48 px. --}}
            <img src="{{ Vite::asset('resources/brand/logo-acl-sceau.svg') }}" width="176" height="176"
                 class="size-28 shrink-0 md:size-44" alt="Action Covid Long – Les Oubliés du Covid">
        @endif
    </div>
</div>
@if ($imagePrincipale)
    <div class="conteneur mt-10">
        <x-image :image="$imagePrincipale" sizes="(min-width: 85rem) 80rem, 100vw" :prioritaire="true"
                 class="max-h-[32rem] w-full rounded-image object-cover" />
    </div>
@endif
