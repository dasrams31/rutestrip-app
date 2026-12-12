@extends('layouts.app')

{{-- Blog of RuteStrip Portal: the article list (BlogController@index). --}}
@section('title', $tag !== '' ? __('Blog RuteStrip: :tag', ['tag' => $tag]) : __('Blog RuteStrip: cerita dan panduan pendakian gunung'))
@section('meta_description', __('Blog RuteStrip: panduan jalur pendakian gunung di Jawa, persiapan mendaki, cerita dari jalur, dan kabar terbaru dari RuteStrip.'))
@section('canonical', $posts->currentPage() > 1 ? $posts->url($posts->currentPage()) : route('blog.index'))
@if($tag !== '')
@section('robots', 'noindex, follow')
@endif

@push('head')
<link rel="alternate" type="application/rss+xml" title="Blog RuteStrip" href="{{ route('blog.feed') }}">
@if($posts->previousPageUrl())<link rel="prev" href="{{ $posts->previousPageUrl() }}">@endif
@if($posts->nextPageUrl())<link rel="next" href="{{ $posts->nextPageUrl() }}">@endif
@endpush

@section('content')
@include('partials.rs-kit')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Blog',
    'name' => 'Blog RuteStrip',
    'url' => route('blog.index'),
    'inLanguage' => 'id',
    'publisher' => ['@type' => 'Organization', 'name' => 'RuteStrip', 'url' => route('hub')],
    'blogPost' => $posts->map(fn ($p) => ['@type' => 'BlogPosting', 'headline' => $p->title, 'url' => route('blog.show', $p), 'datePublished' => $p->published_at->toAtomString()])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'back' => ['href' => route('hub'), 'label' => 'RuteStrip Portal'],
        'eyebrow' => __('Blog RuteStrip'),
        'title' => $tag !== '' ? __('Tulisan tentang :tag', ['tag' => $tag]) : __('Cerita dan panduan dari jalur.'),
        'lead' => __('Panduan jalur, persiapan mendaki, dan kabar dari RuteStrip. Ditulis oleh tim RuteStrip.'),
        'width' => 'max-w-7xl',
        'seed' => 37,
    ])

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($tag !== '')
        <p class="mt-6"><a href="{{ route('blog.index') }}" class="inline-flex items-center gap-2 min-h-[44px] font-semibold text-[#047857] underline underline-offset-4">{{ __('Lihat semua tulisan') }}</a></p>
        @endif

        @if($posts->isEmpty())
        <div class="mt-8 rs-card px-5 py-12 text-center">
            <p class="font-semibold">{{ __('Belum ada tulisan.') }}</p>
            <p class="mt-1 rs-muted">{{ __('Tulisan pertama sedang disiapkan. Sementara itu, cari jalur pendakianmu dulu.') }}</p>
            <a href="{{ rtrim((string) config('app.url'), '/') }}/" class="rs-btn mt-5">{{ __('Cari jalur pendakian') }}</a>
        </div>
        @else
        <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($posts as $p)
            <li class="min-w-0">
                <article class="rs-card h-full overflow-hidden flex flex-col">
                    <a href="{{ route('blog.show', $p) }}" class="block relative overflow-hidden bg-[#053b30] aspect-[16/9]" tabindex="-1" aria-hidden="true">
                        @if($p->coverUrl())
                        <img src="{{ $p->coverUrl() }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover">
                        @else
                        @include('partials.rs-contours', ['seed' => 11 + $p->id, 'tone' => 'dark', 'class' => 'absolute inset-0 w-full h-full pointer-events-none', 'peaks' => [[900, 150, 10], [260, 360, 7]]])
                        @endif
                    </a>
                    <div class="p-5 flex flex-col grow">
                        <p class="text-sm rs-muted"><time datetime="{{ $p->published_at->toDateString() }}">{{ $p->published_at->translatedFormat('j F Y') }}</time> · {{ __(':n menit baca', ['n' => $p->readingMinutes()]) }}</p>
                        <h2 class="rs-display uppercase text-3xl leading-[0.95] mt-2 text-[#053b30] [overflow-wrap:anywhere]">
                            <a href="{{ route('blog.show', $p) }}" class="hover:underline underline-offset-4">{{ $p->title }}</a>
                        </h2>
                        <p class="mt-3 leading-relaxed grow">{{ $p->summary(150) }}</p>
                        <p class="mt-4 text-sm rs-muted">{{ __(':n suka', ['n' => $p->likes_count]) }} · {{ __(':n komentar', ['n' => $p->comments_count]) }}</p>
                    </div>
                </article>
            </li>
            @endforeach
        </ul>

        @if($posts->hasPages())
        <nav class="mt-10 flex items-center justify-between gap-4" aria-label="{{ __('Halaman tulisan') }}">
            @if($posts->previousPageUrl())
            <a href="{{ $posts->previousPageUrl() }}" rel="prev" class="rs-btn">{{ __('Lebih baru') }}</a>
            @else <span></span> @endif
            <p class="text-sm rs-muted">{{ __('Halaman :n dari :total', ['n' => $posts->currentPage(), 'total' => $posts->lastPage()]) }}</p>
            @if($posts->nextPageUrl())
            <a href="{{ $posts->nextPageUrl() }}" rel="next" class="rs-btn">{{ __('Lebih lama') }}</a>
            @else <span></span> @endif
        </nav>
        @endif
        @endif
    </div>
</div>
@endsection
