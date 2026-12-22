{{--
    Sous-menu à deux niveaux (« Parcours de soins » : adulte et pédiatrique, 22/12/2026).
    - Grand écran : un panneau centré sous la barre, une colonne par partie ; une partie de plus de 6 pages occupe deux
      colonnes, lues de haut en bas (ordre du clavier = ordre visuel).
    - Téléphone : chaque partie se replie, ouverte d'office si on s'y trouve ; son titre reste un lien vers sa page.
    Paramètres : $lien (App\Site\Menu), $idMenu.
--}}
@php($largeur = fn (array $enfant) => count($enfant['enfants']) > 6 ? 2 : 1)
<ul id="{{ $idMenu }}" :class="sousMenu ? 'nav:grid!' : 'max-nav:hidden'"
    style="grid-template-columns: {{ collect($lien['enfants'])->map(fn ($e) => 'minmax(0, '.$largeur($e).'fr)')->implode(' ') }}"
    class="m-0 mb-3 ml-5 list-none border-l-2 border-bleu-500 p-0 font-sans font-normal nav:absolute nav:inset-x-0 nav:top-full nav:z-20 nav:mx-auto nav:mb-0 nav:hidden nav:max-h-[calc(100dvh-11rem)] nav:w-[74rem] nav:max-w-[calc(100vw-2rem)] nav:gap-x-4 nav:overflow-y-auto nav:border-t-4 nav:border-l-0 nav:border-gris-800 nav:border-t-bleu-500 nav:bg-[#1c1c1e] nav:p-4 nav:shadow-2xl">
    @foreach ($lien['enfants'] as $partie)
        <li x-data="{ partieOuverte: @js($partie['actif']) }">
            <div class="flex items-stretch nav:border-b nav:border-gris-800">
                <a href="{{ $partie['url'] }}" @if ($partie['courant']) aria-current="page" @endif
                   @class(['flex min-h-11 flex-1 items-center py-2.5 pl-4 font-display text-[1.0625rem] font-bold no-underline nav:rounded-md nav:px-3 nav:text-lg nav:hover:bg-gris-800', 'text-fuchsia-300' => $partie['actif'], 'text-white hover:text-fuchsia-300' => ! $partie['actif']])>{{ $partie['titre'] }}</a>
                @if ($partie['enfants'])
                    <button type="button" class="flex min-h-11 min-w-11 items-center justify-center text-white hover:text-fuchsia-300 nav:hidden"
                            :aria-expanded="partieOuverte.toString()" aria-expanded="false" aria-controls="{{ $idMenu }}-{{ $loop->index }}"
                            @click="partieOuverte = ! partieOuverte">
                        <x-icone nom="chevron" taille="18" class="transition-transform motion-reduce:transition-none" x-bind:class="partieOuverte && 'rotate-180'" />
                        <span class="sr-only">Pages de « {{ $partie['titre'] }} »</span>
                    </button>
                @endif
            </div>
            @if ($partie['enfants'])
                <ul id="{{ $idMenu }}-{{ $loop->index }}" :class="{ 'max-nav:hidden': ! partieOuverte }"
                    style="grid-template-rows: repeat({{ (int) ceil(count($partie['enfants']) / $largeur($partie)) }}, auto)"
                    @class(['m-0 mb-2 ml-4 list-none border-l border-gris-800 p-0 nav:mt-2 nav:mb-0 nav:ml-0 nav:border-l-0', 'nav:grid nav:grid-flow-col nav:grid-cols-2 nav:gap-x-2' => $largeur($partie) === 2])>
                    @foreach ($partie['enfants'] as $page)
                        <li>
                            <a href="{{ $page['url'] }}" @if ($page['courant']) aria-current="page" @endif
                               @class(['flex min-h-11 items-center py-2 pl-4 text-base leading-snug no-underline nav:rounded-md nav:px-3 nav:hover:bg-gris-800', 'text-fuchsia-300' => $page['actif'], 'text-gris-300 hover:text-white nav:text-white' => ! $page['actif']])>{{ $page['titre'] }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ul>
