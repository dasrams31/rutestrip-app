@extends('layouts.app')

{{-- One blog article of RuteStrip Portal (BlogController@show): text, likes, comments. --}}
@php
    $url = route('blog.show', $post);
    $cover = $post->coverUrl();
    $summary = $post->summary(160);
    $authorName = $post->author?->name ?? 'Tim RuteStrip';
@endphp
@section('title', $post->title)
@section('meta_description', $summary)
@section('canonical', $url)
@section('og_type', 'article')
@if($cover)
@section('og_image', $cover)
@section('og_image_alt', $post->cover_alt ?: $post->title)
@endif
@unless($post->isPublic())
@section('robots', 'noindex, nofollow')
@endunless

@push('head')
<link rel="alternate" type="application/rss+xml" title="Blog RuteStrip" href="{{ route('blog.feed') }}">
@if($post->isPublic())
<meta property="article:published_time" content="{{ $post->published_at->toAtomString() }}">
<meta property="article:modified_time" content="{{ $post->updated_at->toAtomString() }}">
@foreach($post->tagList() as $t)
<meta property="article:tag" content="{{ $t }}">
@endforeach
@endif
@endpush

@section('content')
@include('partials.rs-kit')
@if($post->isPublic())
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        array_filter([
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $summary,
            'image' => $cover ? [$cover] : null,
            'datePublished' => $post->published_at->toAtomString(),
            'dateModified' => $post->updated_at->toAtomString(),
            'inLanguage' => 'id',
            'keywords' => $post->tagList() ? implode(', ', $post->tagList()) : null,
            'author' => ['@type' => 'Organization', 'name' => 'RuteStrip', 'url' => route('hub')],
            'publisher' => ['@type' => 'Organization', 'name' => 'RuteStrip', 'url' => route('hub'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/og/rutestrip-og.png')]],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'commentCount' => $comments->count(),
            'interactionStatistic' => ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/LikeAction', 'userInteractionCount' => $likes],
        ]),
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'RuteStrip Portal', 'item' => route('hub')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => route('blog.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => $url],
            ],
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
<style>
    /* Article text: the Markdown an admin wrote, rendered to plain HTML. */
    .rs-prose { font-size: 1.0625rem; line-height: 1.75; color: #14231d; overflow-wrap: anywhere; }
    .rs-prose > * + * { margin-top: 1.15em; }
    .rs-prose h2 { font-family: 'Barlow Condensed', sans-serif; font-weight: 800; text-transform: uppercase; font-size: 2rem; line-height: 1; color: #053b30; margin-top: 1.8em; }
    .rs-prose h3 { font-weight: 700; font-size: 1.25rem; line-height: 1.3; color: #053b30; margin-top: 1.6em; }
    .rs-prose a { color: #047857; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
    .rs-prose ul { list-style: disc; padding-left: 1.4em; }
    .rs-prose ol { list-style: decimal; padding-left: 1.4em; }
    .rs-prose li + li { margin-top: .4em; }
    .rs-prose img { max-width: 100%; height: auto; border-radius: 8px; }
    .rs-prose blockquote { border-left: 4px solid #047857; padding: .2em 0 .2em 1em; color: #4b5d55; }
    .rs-prose code { background: #e7efe9; padding: .1em .35em; border-radius: 4px; font-size: .9em; }
    .rs-prose pre { background: #053b30; color: #ecfdf5; padding: 1em; border-radius: 8px; overflow-x: auto; }
    .rs-prose pre code { background: transparent; padding: 0; }
    .rs-prose table { width: 100%; border-collapse: collapse; display: block; overflow-x: auto; }
    .rs-prose th, .rs-prose td { border: 1px solid #dcd8c9; padding: .5em .7em; text-align: left; }
    .rs-prose hr { border: 0; border-top: 1px solid #dcd8c9; }
</style>
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'back' => ['href' => route('blog.index'), 'label' => __('Blog RuteStrip')],
        'eyebrow' => $post->isPublic()
            ? $post->published_at->translatedFormat('j F Y') . ' · ' . __(':n menit baca', ['n' => $post->readingMinutes()])
            : __('Draf: belum tampil di portal'),
        'title' => $post->title,
        'width' => 'max-w-3xl',
        'seed' => 19 + $post->id,
        'titleClass' => 'text-[clamp(2rem,7.5vw,3.25rem)]',
    ])

    <article class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <p class="mt-6 text-sm rs-muted">{{ __('Ditulis oleh :name', ['name' => $authorName]) }}</p>

        @if($cover)
        <figure class="mt-5">
            <img src="{{ $cover }}" alt="{{ $post->cover_alt ?: '' }}" class="w-full rounded-lg border rs-rule" decoding="async" fetchpriority="high">
        </figure>
        @endif

        <div class="rs-prose mt-7">{!! $post->html() !!}</div>

        @if($post->tagList())
        <ul class="mt-8 flex flex-wrap gap-2" aria-label="{{ __('Topik') }}">
            @foreach($post->tagList() as $t)
            <li><a href="{{ route('blog.index', ['tag' => $t]) }}" rel="nofollow" class="rs-chip rs-chip-plain min-h-[36px] hover:underline">{{ $t }}</a></li>
            @endforeach
        </ul>
        @endif

        {{-- Like (no login needed) and share. --}}
        <div id="suka" class="mt-8 py-5 border-y rs-rule flex flex-wrap items-center gap-3 scroll-mt-24">
            @if($post->isPublic())
            <form method="POST" action="{{ route('blog.like', $post) }}" data-blog-like>
                @csrf
                <button type="submit" aria-pressed="{{ $liked ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-2 min-h-[48px] px-4 rounded-lg border-2 font-bold transition-colors {{ $liked ? 'bg-[#047857] border-[#047857] text-white' : 'bg-white border-[#053b30] text-[#053b30] hover:bg-[#ecfdf5]' }}">
                    <x-icon name="heart" class="w-5 h-5 shrink-0" />
                    <span data-like-label>{{ $liked ? __('Disukai') : __('Suka') }}</span>
                    <span class="rs-num" data-like-count>{{ $likes }}</span>
                </button>
            </form>
            @endif
            <a href="https://wa.me/?text={{ rawurlencode($post->title . ' ' . $url) }}" target="_blank" rel="noopener" class="inline-flex items-center min-h-[48px] px-3 font-semibold text-[#047857] underline underline-offset-4">{{ __('Bagikan ke WhatsApp') }}</a>
            <button type="button" data-copy-link="{{ $url }}" class="inline-flex items-center min-h-[48px] px-3 font-semibold text-[#047857] underline underline-offset-4">{{ __('Salin tautan') }}</button>
            <span class="text-sm rs-muted" role="status" data-copy-status></span>
        </div>

        {{-- Comments: reading is open, writing needs an account. --}}
        <section id="komentar" class="mt-10 scroll-mt-24" aria-labelledby="komentar-title">
            <h2 id="komentar-title" class="rs-display uppercase text-[clamp(2rem,6vw,2.75rem)] leading-none text-[#053b30]">{{ __('Komentar') }} <span class="rs-num text-[#4b5d55]">({{ $comments->count() }})</span></h2>

            @if($comments->isEmpty())
            <p class="mt-4 rs-muted">{{ __('Belum ada komentar. Punya pertanyaan atau pengalaman di jalur ini? Tulis di bawah.') }}</p>
            @else
            <ol class="mt-5 space-y-4">
                @foreach($comments as $c)
                <li id="komentar-{{ $c->id }}" class="rs-card p-4 scroll-mt-24">
                    <div class="flex items-start gap-3">
                        @include('linimasa.partials.avatar', ['name' => $c->user?->name, 'photo' => $c->user?->avatarUrl(), 'size' => 'sm'])
                        <div class="min-w-0 grow">
                            <p class="font-semibold [overflow-wrap:anywhere]">{{ $c->user?->name ?? __('Pendaki') }}</p>
                            <p class="text-sm rs-muted"><time datetime="{{ $c->created_at->toAtomString() }}">{{ $c->created_at->translatedFormat('j F Y, H:i') }}</time></p>
                            <p class="mt-2 leading-relaxed whitespace-pre-line [overflow-wrap:anywhere]">{{ $c->body }}</p>
                            @auth
                            @if((int) $c->user_id === (int) auth()->id() || auth()->user()->isAdmin())
                            <form method="POST" action="{{ route('blog.comments.destroy', [$post, $c->id]) }}" onsubmit="return confirm(@js(__('Hapus komentar ini?')))">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex items-center min-h-[44px] text-sm font-semibold text-[#991b1b] underline underline-offset-4">{{ __('Hapus') }}</button>
                            </form>
                            @endif
                            @endauth
                        </div>
                    </div>
                </li>
                @endforeach
            </ol>
            @endif

            @if($post->isPublic())
            @auth
            <form method="POST" action="{{ route('blog.comments.store', $post) }}" class="mt-6 rs-card p-4 sm:p-5">
                @csrf
                <label for="comment-body" class="rs-label">{{ __('Tulis komentar sebagai :name', ['name' => auth()->user()->name]) }}</label>
                <textarea name="body" id="comment-body" rows="4" required maxlength="{{ \App\Models\BlogComment::MAX }}" class="rs-input"
                          @error('body') aria-invalid="true" aria-describedby="comment-error" @enderror>{{ old('body') }}</textarea>
                @error('body')
                <p id="comment-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                @enderror
                <button type="submit" class="rs-btn mt-4">{{ __('Kirim komentar') }}</button>
            </form>
            @else
            <div class="mt-6 rs-card p-5">
                <p class="font-semibold">{{ __('Masuk untuk ikut berkomentar.') }}</p>
                <p class="mt-1 rs-muted">{{ __('Akunnya sama dengan akun RuteStrip di rutestrip.ai.id dan aplikasi Android.') }}</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" class="rs-btn">{{ __('Masuk') }}</a>
                    <a href="{{ route('register') }}" class="rs-btn-ghost">{{ __('Buat akun') }}</a>
                </div>
            </div>
            @endauth
            @endif
        </section>
    </article>

    @if($more->isNotEmpty())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-14" aria-labelledby="more-title">
        <h2 id="more-title" class="rs-display uppercase text-[clamp(2rem,6vw,2.75rem)] leading-none text-[#053b30]">{{ __('Tulisan lain') }}</h2>
        <ul class="mt-5 grid gap-5 sm:grid-cols-3">
            @foreach($more as $m)
            <li class="rs-card p-5 min-w-0">
                <p class="text-sm rs-muted">{{ $m->published_at->translatedFormat('j F Y') }}</p>
                <h3 class="rs-display uppercase text-2xl leading-none mt-2 [overflow-wrap:anywhere]"><a href="{{ route('blog.show', $m) }}" class="text-[#053b30] hover:underline underline-offset-4">{{ $m->title }}</a></h3>
                <p class="mt-2 text-sm leading-relaxed">{{ $m->summary(110) }}</p>
            </li>
            @endforeach
        </ul>
    </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Like without a page reload; the form still works when scripts are off.
    var form = document.querySelector('[data-blog-like]');
    if (form) {
        var txt = { on: @js(__('Disukai')), off: @js(__('Suka')) };
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = form.querySelector('button');
            if (btn.disabled) return;
            btn.disabled = true;
            var want = btn.getAttribute('aria-pressed') !== 'true';
            var body = new FormData(form);
            body.append('liked', want ? '1' : '0');
            fetch(form.action, { method: 'POST', body: body, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(function (d) {
                    btn.setAttribute('aria-pressed', d.liked ? 'true' : 'false');
                    btn.className = btn.className.replace(/bg-\[#047857\] border-\[#047857\] text-white|bg-white border-\[#053b30\] text-\[#053b30\] hover:bg-\[#ecfdf5\]/,
                        d.liked ? 'bg-[#047857] border-[#047857] text-white' : 'bg-white border-[#053b30] text-[#053b30] hover:bg-[#ecfdf5]');
                    form.querySelector('[data-like-label]').textContent = d.liked ? txt.on : txt.off;
                    form.querySelector('[data-like-count]').textContent = d.count;
                })
                .catch(function () { form.submit(); })
                .finally(function () { btn.disabled = false; });
        });
    }
    var copy = document.querySelector('[data-copy-link]');
    if (copy) {
        copy.addEventListener('click', function () {
            var status = document.querySelector('[data-copy-status]');
            var done = function (ok) { status.textContent = ok ? @js(__('Tautan disalin.')) : copy.getAttribute('data-copy-link'); };
            if (navigator.clipboard) { navigator.clipboard.writeText(copy.getAttribute('data-copy-link')).then(function () { done(true); }, function () { done(false); }); }
            else { done(false); }
        });
    }
})();
</script>
@endpush
