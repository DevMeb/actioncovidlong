{{-- Avis médical et numéros d'urgence (champs « Avis médical » de la page Contact). --}}
@if (filled((string) ($urgence_titre ?? '')))
    <div class="sur-fond-sombre flex flex-col gap-2 rounded-lg bg-nuit px-6 py-5.5 text-white">
        <p class="m-0 font-display text-lg leading-snug font-extrabold md:text-[1.1875rem]">{{ $urgence_titre }}</p>
        @if (filled((string) ($urgence_texte ?? '')))
            <p class="m-0 text-[1.0625rem] text-gris-300">{{ $urgence_texte }}</p>
        @endif
    </div>
@endif
