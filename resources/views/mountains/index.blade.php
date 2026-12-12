@extends('layouts.app')

@section('title', __('Daftar gunung dan jalur pendakiannya'))
@section('meta_description', __('Daftar gunung dan bukit di RuteStrip. Buka satu gunung untuk membandingkan semua jalur pendakiannya: jarak, tanjakan, perkiraan waktu, dan tingkat kesulitan.'))

@php
    $isEn = app()->getLocale() === 'en';
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, $isEn ? '.' : ',', $isEn ? ',' : '.');
@endphp

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'eyebrow' => __('RuteStrip'),
        'title' => __('Gunung dan bukit'),
        'lead' => __(':count gunung dan bukit dari :routes jalur di RuteStrip. Buka satu gunung untuk membandingkan semua jalurnya.', ['count' => $n($mountains->count()), 'routes' => $n($mountains->sum('routes'))]),
        'width' => 'max-w-7xl',
        'seed' => 41,
    ])

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{ q: '', province: '' }">
        <div class="rs-card p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2 min-w-0">
                <label for="mountain-q" class="rs-label">{{ __('Cari nama gunung') }}</label>
                <input type="search" id="mountain-q" x-model="q" autocomplete="off" class="rs-input">
            </div>
            <div class="min-w-0">
                <label for="mountain-province" class="rs-label">{{ __('Provinsi') }}</label>
                <select id="mountain-province" x-model="province" class="rs-input">
                    <option value="">{{ __('Semua provinsi') }}</option>
                    @foreach($provinces as $province)
                    <option value="{{ $province }}">{{ $province }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <ul class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($mountains as $m)
            <li x-show="(q.trim() === '' || @js(mb_strtolower($m['name'])).includes(q.trim().toLowerCase())) && (province === '' || @js($m['provinces']).includes(province))">
                <a href="{{ route('mountains.show', $m['slug']) }}" class="rs-card block h-full p-4 sm:p-5 hover:border-rs-z7 transition-colors">
                    <h2 class="rs-display uppercase text-2xl text-rs-z9 leading-none [overflow-wrap:anywhere]">{{ $m['name'] }}</h2>
                    <p class="mt-2 text-sm text-rs-muted">{{ implode(', ', $m['provinces']) }}</p>
                    <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-2 border-t border-rs-line pt-3">
                        <div><dt class="text-sm text-rs-muted">{{ __('Jalur') }}</dt><dd class="rs-display rs-num text-2xl text-rs-z9 leading-none mt-1">{{ $n($m['routes']) }}</dd></div>
                        @if($m['highest_m'])
                        <div><dt class="text-sm text-rs-muted">{{ __('Titik tertinggi') }}</dt><dd class="rs-display rs-num text-2xl text-rs-z9 leading-none mt-1">{{ $n($m['highest_m']) }} <span class="text-base">mdpl</span></dd></div>
                        @endif
                    </dl>
                </a>
            </li>
            @endforeach
        </ul>
        <p class="mt-6 text-sm text-rs-muted leading-relaxed">{{ __('Titik tertinggi diambil dari rekaman GPS jalur, jadi bisa sedikit berbeda dari ketinggian resmi puncak.') }}</p>
    </div>
</div>
@endsection
