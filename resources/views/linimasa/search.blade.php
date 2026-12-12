@extends('layouts.app')

{{-- Linimasa: find hikers by name, and hikers worth following (LinimasaController@search). --}}
@section('title', __('Cari pendaki'))
@section('robots', 'noindex, nofollow')

@section('content')
@include('partials.rs-kit')
@include('linimasa.partials.scripts')
@php
    $list = function (array $people) {
        return view('linimasa.partials.people-list', ['people' => $people])->render();
    };
@endphp
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'title' => __('Cari pendaki'),
        'lead' => __('Cari teman mendaki dengan namanya, lalu ikuti supaya kirimannya muncul di linimasamu.'),
        'width' => 'max-w-5xl',
        'seed' => 213,
        'tabs' => $tabs,
        'tabsLabel' => __('Bagian linimasa'),
    ])

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <form method="GET" action="{{ route('linimasa.search') }}" role="search" class="rs-card p-4 sm:p-5">
            <label for="user-q" class="rs-label">{{ __('Nama pendaki') }}</label>
            <div class="flex flex-col min-[420px]:flex-row gap-3">
                <input type="search" name="q" id="user-q" value="{{ $q }}" minlength="2" maxlength="60" required autocomplete="off" class="rs-input min-w-0" aria-describedby="user-q-hint">
                <button type="submit" class="rs-btn shrink-0"><x-icon name="search" class="w-5 h-5 shrink-0" /><span>{{ __('Cari') }}</span></button>
            </div>
            <p id="user-q-hint" class="mt-2 text-sm rs-muted">{{ __('Ketik minimal 2 huruf dari nama pendaki.') }}</p>
        </form>

        @if($q !== '')
        <section class="mt-8" aria-labelledby="found-title">
            <h2 id="found-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Hasil untuk ":q"', ['q' => $q]) }}</h2>
            @if(mb_strlen($q) < 2)
            <p class="mt-3 rs-muted">{{ __('Ketik minimal 2 huruf dari nama pendaki.') }}</p>
            @elseif(empty($people))
            <div class="mt-4 rs-card p-6">
                <p class="font-semibold">{{ __('Tidak ada pendaki dengan nama itu.') }}</p>
                <p class="mt-1 rs-muted">{{ __('Coba sebagian namanya saja, atau ejaan lain.') }}</p>
            </div>
            @else
            <div class="mt-4">{!! $list($people) !!}</div>
            @endif
        </section>
        @endif

        @if(!empty($suggestions))
        <section class="mt-10" aria-labelledby="suggest-title">
            <h2 id="suggest-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Pendaki untuk diikuti') }}</h2>
            <p class="mt-2 rs-muted">{{ __('Pendaki yang belum kamu ikuti. Yang sudah mengikutimu tampil lebih dulu, lalu yang paling banyak pengikutnya.') }}</p>
            <div class="mt-4">{!! $list($suggestions) !!}</div>
        </section>
        @endif
    </div>
</div>
@endsection
