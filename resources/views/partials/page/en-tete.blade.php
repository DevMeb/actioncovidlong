{{-- En-tête des pages intérieures (maquette B) : bandeau sombre dans le prolongement du menu, fil d'Ariane, titre en capitales, chapô, image principale. --}}
@php
    $entreeCourante = isset($id) ? \Statamic\Facades\Entry::find((string) $id) : null;
    $imagePrincipale = \App\Content\Support\ImageResponsive::depuis($hero_image ?? null);
@endphp
@php($avecLogo = \Statamic\View\Blade\value($afficher_sceau ?? false))
<div class="sur-fond-sombre border-t border-gris-800 bg-nuit text-white">
    <div @class(['conteneur pt-10 pb-12 md:pt-14 md:pb-18', 'flex flex-col-reverse gap-8 md:flex-row md:items-center md:justify-between' => $avecLogo])>
        <div>
            <x-fil-ariane :etapes="\App\Content\FilAriane::pour($entreeCourante)" class="mb-6" />
            <h1 class="m-0 max-w-5xl text-[clamp(1.875rem,6vw,4rem)] leading-[1.05] font-black uppercase">{{ $title }}</h1>
            <div class="barre-fuchsia mt-6" aria-hidden="true"></div>
            @if (filled((string) ($intro ?? '')))
                <p class="mt-6 mb-0 max-w-3xl text-xl leading-normal text-gris-300 md:text-[1.375rem]">{{ $intro }}</p>
            @endif
        </div>
        @if ($avecLogo)
            {{-- Logo complet (LOGO.md) : jamais posé directement sur le fond noir, d'où la pastille blanche. --}}
            <div class="w-full max-w-80 shrink-0 rounded-[1.25rem] bg-white p-4 md:w-80 md:p-5">
                <x-logo-complet class="w-full" />
            </div>
        @endif
    </div>
</div>
@if ($imagePrincipale)
    <div class="conteneur mt-10">
        <x-image :image="$imagePrincipale" sizes="(min-width: 85rem) 80rem, 100vw" :prioritaire="true"
                 class="max-h-[32rem] w-full rounded-image object-cover" />
    </div>
@endif
