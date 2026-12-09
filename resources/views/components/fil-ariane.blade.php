@props(['etapes'])
@if (count($etapes) > 1)
    <nav aria-label="Fil d’Ariane" {{ $attributes->merge(['class' => 'text-[0.9375rem]']) }}>
        <ol class="m-0 flex list-none flex-wrap items-center gap-x-2 gap-y-1 p-0 text-gris-400">
            @foreach ($etapes as $etape)
                <li class="flex items-center gap-2">
                    @if ($loop->last)
                        <span aria-current="page">{{ $etape['titre'] }}</span>
                    @else
                        <a href="{{ $etape['url'] }}" class="text-gris-400 hover:text-white">{{ $etape['titre'] }}</a>
                        <span aria-hidden="true">›</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
