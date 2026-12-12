{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title>Blog RuteStrip</title>
    <link>{{ route('blog.index') }}</link>
    <atom:link href="{{ route('blog.feed') }}" rel="self" type="application/rss+xml" />
    <description>{{ __('Panduan jalur pendakian gunung di Jawa, persiapan mendaki, dan kabar dari RuteStrip.') }}</description>
    <language>id</language>
    @foreach($posts as $p)
    <item>
        <title>{{ $p->title }}</title>
        <link>{{ route('blog.show', $p) }}</link>
        <guid isPermaLink="true">{{ route('blog.show', $p) }}</guid>
        <pubDate>{{ $p->published_at->toRssString() }}</pubDate>
        <description>{{ $p->summary(300) }}</description>
    </item>
    @endforeach
</channel>
</rss>
