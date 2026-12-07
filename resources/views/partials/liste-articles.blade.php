<ul>
    @foreach ($articles as $article)
        <li>
            <a href="{{ $article->url }}">{{ $article->title }}</a>
            – {{ $article->type?->label() }} – {{ $article->date?->translatedFormat('j F Y') }}
            <p>{{ $article->excerpt }}</p>
        </li>
    @endforeach
</ul>
