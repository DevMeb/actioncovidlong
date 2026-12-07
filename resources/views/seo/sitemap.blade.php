{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($entrees as $entree)
    <url>
        <loc>{{ \App\Seo\Url::absolue($entree->url()) }}</loc>
        <lastmod>{{ $entree->lastModified()->toW3cString() }}</lastmod>
    </url>
@endforeach
</urlset>
