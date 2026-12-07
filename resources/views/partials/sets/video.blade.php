{{-- Vidéo chargée seulement au clic, en mode sans cookie (SPEC §4.6). --}}
@php($integration = \App\Content\Support\Video::integration((string) ($set['url'] ?? '')))
@if ($integration)
    <figure class="my-8" x-data="{ lancee: false }">
        <div class="relative aspect-video overflow-hidden rounded-image bg-nuit">
            <template x-if="lancee">
                <iframe src="{{ $integration }}" title="{{ $set['titre'] }}" class="absolute inset-0 size-full" loading="lazy"
                        allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
            </template>
            <button type="button" x-show="! lancee" @click="lancee = true"
                    class="sur-fond-sombre absolute inset-0 flex flex-col items-center justify-center gap-4 p-6 text-center text-white">
                <span class="flex size-18 items-center justify-center rounded-full bg-fuchsia-700"><x-icone nom="lecture" taille="32" /></span>
                <span class="font-display text-lg font-bold">Lire la vidéo : {{ $set['titre'] }}</span>
                <span class="text-[0.9375rem] text-gris-200">La vidéo est hébergée par une plateforme externe, qui peut déposer des cookies une fois lancée.</span>
            </button>
        </div>
        <figcaption class="mt-2 text-[0.9375rem] text-gris-600">
            <a href="{{ $set['url'] }}" rel="noopener">Voir la vidéo sur le site d’origine</a>
        </figcaption>
    </figure>
@endif
