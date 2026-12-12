@extends('layouts.app')

{{-- Linimasa: likes and comments on your posts and new followers (LinimasaController@notifications). --}}
@section('title', __('Notifikasi'))
@section('robots', 'noindex, nofollow')

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'title' => __('Notifikasi'),
        'lead' => __('Siapa yang menyukai dan mengomentari kirimanmu, dan siapa yang baru mengikutimu.'),
        'width' => 'max-w-5xl',
        'seed' => 217,
        'tabs' => $tabs,
        'tabsLabel' => __('Bagian linimasa'),
    ])

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if($items->isEmpty())
        <div class="rs-card p-6">
            <p class="font-semibold">{{ __('Belum ada notifikasi.') }}</p>
            <p class="mt-1 rs-muted">{{ __('Notifikasi muncul saat ada yang menyukai atau mengomentari kirimanmu, atau mulai mengikutimu.') }}</p>
            <a href="{{ route('linimasa') }}" class="rs-btn mt-5">{{ __('Tulis kiriman') }}</a>
        </div>
        @else
        <ol class="rs-card divide-y divide-[#ece9de]">
            @foreach($items as $n)
            @php
                $href = $n['post_id'] ? route('posts.show', $n['post_id']) . ($n['type'] === 'comment' ? '#komentar' : '') : route('profiles.show', $n['actor']->id);
                $what = match ($n['type']) {
                    'like'    => __('menyukai kirimanmu'),
                    'comment' => __('mengomentari kirimanmu'),
                    default   => __('mulai mengikutimu'),
                };
            @endphp
            <li class="flex items-start gap-3 px-4 sm:px-5 py-3.5 {{ $n['unread'] ? 'bg-[#ecfdf5]' : '' }}">
                <a href="{{ route('profiles.show', $n['actor']->id) }}" tabindex="-1" aria-hidden="true" class="shrink-0 rounded-lg">
                    @include('linimasa.partials.avatar', ['name' => $n['actor']->name, 'photo' => $n['actor']->avatarUrl(), 'size' => 'md'])
                </a>
                <div class="min-w-0 flex-1">
                    <p class="[overflow-wrap:anywhere]">
                        <a href="{{ route('profiles.show', $n['actor']->id) }}" class="font-semibold hover:underline underline-offset-2">{{ $n['actor']->name }}</a>
                        <a href="{{ $href }}" class="hover:underline underline-offset-2">{{ $what }}</a>
                        @if($n['unread'])<span class="rs-chip rs-chip-ok ml-1">{{ __('Baru') }}</span>@endif
                    </p>
                    @if(filled($n['text']))
                    <p class="mt-1 text-sm rs-muted [overflow-wrap:anywhere]">{{ \Illuminate\Support\Str::limit($n['text'], 120) }}</p>
                    @endif
                    <p class="mt-1 text-sm rs-muted"><time datetime="{{ $n['at']->toAtomString() }}">{{ $n['at']->diffForHumans() }}</time></p>
                </div>
            </li>
            @endforeach
        </ol>
        @endif
    </div>
</div>
@endsection
