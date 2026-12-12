@extends('layouts.app')

@section('title', __('Blog') . ' | ' . __('Panel admin'))

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'eyebrow' => __('Panel admin'),
        'title' => __('Blog portal.'),
        'lead' => __('Tulisan yang terbit tampil di RuteStrip Portal dan masuk sitemap supaya bisa ditemukan mesin pencari.'),
        'width' => 'max-w-7xl',
        'seed' => 67,
        'tabs' => \App\Support\AdminNav::tabs('blog'),
        'actions' => [
            ['href' => route('admin.blog.create'), 'label' => __('Tulis tulisan baru'), 'style' => 'sign', 'icon' => 'plus'],
            ['href' => route('blog.index'), 'label' => __('Buka blog di portal')],
        ],
    ])

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(session('error'))
        <p class="mt-6 rs-card px-5 py-4 text-[#7f1d1d] font-medium" role="alert">{{ session('error') }}</p>
        @endif

        <section class="mt-8" aria-labelledby="posts-title">
            <h2 id="posts-title" class="rs-display uppercase text-[clamp(2rem,6vw,2.75rem)] leading-none text-[#053b30]">{{ __('Tulisan') }}</h2>

            @if($posts->isEmpty())
            <div class="mt-4 rs-card px-5 py-10 text-center">
                <p class="font-semibold">{{ __('Belum ada tulisan.') }}</p>
                <p class="mt-1 text-sm rs-muted">{{ __('Mulai dari satu panduan jalur atau cerita pendakian.') }}</p>
                <a href="{{ route('admin.blog.create') }}" class="rs-btn mt-5">{{ __('Tulis tulisan baru') }}</a>
            </div>
            @else
            <div class="mt-4 rs-card rs-table-wrap">
                <table class="rs-table">
                    <thead><tr><th>{{ __('Judul') }}</th><th>{{ __('Status') }}</th><th>{{ __('Dibaca') }}</th><th>{{ __('Suka') }}</th><th>{{ __('Komentar') }}</th><th><span class="sr-only">{{ __('Aksi') }}</span></th></tr></thead>
                    <tbody>
                        @foreach($posts as $p)
                        <tr>
                            <td>
                                <a href="{{ route('admin.blog.edit', $p->id) }}" class="font-semibold text-[#047857] hover:underline underline-offset-2 [overflow-wrap:anywhere]">{{ $p->title }}</a>
                                <span class="block text-sm rs-muted [overflow-wrap:anywhere]">/blog/{{ $p->slug }}</span>
                            </td>
                            <td>
                                @if($p->isPublic())
                                <span class="rs-chip rs-chip-ok">{{ __('Terbit') }}</span>
                                <span class="block text-sm rs-muted">{{ $p->published_at->translatedFormat('j M Y') }}</span>
                                @elseif($p->status === \App\Models\BlogPost::PUBLISHED)
                                <span class="rs-chip rs-chip-warn">{{ __('Dijadwalkan') }}</span>
                                <span class="block text-sm rs-muted">{{ $p->published_at->translatedFormat('j M Y, H:i') }}</span>
                                @else
                                <span class="rs-chip rs-chip-plain">{{ __('Draf') }}</span>
                                @endif
                            </td>
                            <td class="rs-num">{{ $p->views }}</td>
                            <td class="rs-num">{{ $p->likes_count }}</td>
                            <td class="rs-num">{{ $p->comments_count }}</td>
                            <td>
                                <div class="flex flex-wrap gap-x-4">
                                    <a href="{{ route('blog.show', $p) }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] underline underline-offset-4">{{ __('Lihat') }}</a>
                                    <form method="POST" action="{{ route('admin.blog.destroy', $p->id) }}" onsubmit="return confirm(@js(__('Hapus tulisan ini beserta komentar dan sukanya? Tidak bisa dikembalikan.')))">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex items-center min-h-[44px] font-semibold text-[#991b1b] underline underline-offset-4">{{ __('Hapus') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $posts->links() }}</div>
            @endif
        </section>

        @if($comments->isNotEmpty())
        <section class="mt-12" aria-labelledby="comments-title">
            <h2 id="comments-title" class="rs-display uppercase text-[clamp(2rem,6vw,2.75rem)] leading-none text-[#053b30]">{{ __('Komentar terbaru') }}</h2>
            <div class="mt-4 rs-card rs-table-wrap">
                <table class="rs-table">
                    <thead><tr><th>{{ __('Komentar') }}</th><th>{{ __('Penulis') }}</th><th>{{ __('Tulisan') }}</th><th><span class="sr-only">{{ __('Aksi') }}</span></th></tr></thead>
                    <tbody>
                        @foreach($comments as $c)
                        <tr>
                            <td><span class="block text-sm rs-muted">{{ $c->created_at->translatedFormat('j M Y, H:i') }}</span><span class="[overflow-wrap:anywhere]">{{ \Illuminate\Support\Str::limit($c->body, 220) }}</span></td>
                            <td>@if($c->user)<a href="{{ route('admin.users.show', $c->user) }}" class="text-[#047857] hover:underline underline-offset-2">{{ $c->user->name }}</a>@endif</td>
                            <td>@if($c->post)<a href="{{ route('blog.show', $c->post) }}#komentar-{{ $c->id }}" class="text-[#047857] hover:underline underline-offset-2 [overflow-wrap:anywhere]">{{ $c->post->title }}</a>@endif</td>
                            <td>
                                <form method="POST" action="{{ route('admin.blog.comments.destroy', $c->id) }}" onsubmit="return confirm(@js(__('Hapus komentar ini?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center min-h-[44px] font-semibold text-[#991b1b] underline underline-offset-4">{{ __('Hapus') }}</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        @endif
    </div>
</div>
@endsection
