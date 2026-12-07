{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $nom }}</title>
        <link>{{ \App\Seo\Url::absolue('/') }}</link>
        <description>{{ $description }}</description>
        <language>fr-FR</language>
        <atom:link href="{{ \App\Seo\Url::absolue('/feed') }}" rel="self" type="application/rss+xml"/>
        @if ($articles->isNotEmpty())
            <lastBuildDate>{{ $articles->first()->date()->toRssString() }}</lastBuildDate>
        @endif
        @foreach ($articles as $article)
            <item>
                <title>{{ $article->get('title') }}</title>
                <link>{{ \App\Seo\Url::absolue($article->url()) }}</link>
                <guid isPermaLink="true">{{ \App\Seo\Url::absolue($article->url()) }}</guid>
                <pubDate>{{ $article->date()->toRssString() }}</pubDate>
                <description>{{ $article->get('excerpt') }}</description>
                @foreach ($article->augmentedValue('rubriques')->value()?->get() ?? [] as $rubrique)
                    <category>{{ $rubrique->title() }}</category>
                @endforeach
            </item>
        @endforeach
    </channel>
</rss>
