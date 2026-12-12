@extends('layouts.app')

@php
    $isEn = app()->getLocale() === 'en';
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, $isEn ? '.' : ',', $isEn ? ',' : '.');
    $place = implode(', ', array_merge($mountain['regencies'], $mountain['provinces']));
    $shortest = $routes->sortBy('distance_km')->first();
    $gentlest = $routes->sortBy('average_grade_pct')->first();
    $tone = ['Mudah' => 'bg-[#d1fae5] text-[#053b30]', 'Sedang' => 'bg-[#fef3c7] text-[#78350f]', 'Sulit' => 'bg-[#fed7aa] text-[#7c2d12]', 'Sangat Sulit' => 'bg-[#fee2e2] text-[#7f1d1d]'];
@endphp

@section('title', __('Jalur pendakian :name', ['name' => $mountain['name']]))
@section('meta_description', __(':name: :count jalur pendakian di RuteStrip dengan jarak, tanjakan, perkiraan waktu, dan tingkat kesulitan masing-masing.', ['name' => $mountain['name'], 'count' => $routes->count()]))

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'back' => ['href' => route('mountains.index'), 'label' => __('Gunung dan bukit')],
        'eyebrow' => $place,
        'title' => $mountain['name'],
        'lead' => $routes->count() > 1
            ? __(':count jalur pendakian di RuteStrip, diurutkan dari yang paling ringan.', ['count' => $routes->count()])
            : __('Satu jalur pendakian di RuteStrip.'),
        'width' => 'max-w-7xl',
        'seed' => 23 + (crc32($mountain['slug']) % 60),
    ])

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-12">
        <dl class="rs-card p-4 sm:p-5 grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-5">
            <div><dt class="text-sm text-rs-muted">{{ __('Jalur') }}</dt><dd class="rs-display rs-num text-4xl text-rs-z9 leading-none mt-1">{{ $n($routes->count()) }}</dd></div>
            @if($mountain['highest_m'])
            <div><dt class="text-sm text-rs-muted">{{ __('Titik tertinggi') }}</dt><dd class="rs-display rs-num text-4xl text-rs-z9 leading-none mt-1">{{ $n($mountain['highest_m']) }} <span class="text-xl">mdpl</span></dd></div>
            @endif
            @if($shortest?->distance_km)
            <div><dt class="text-sm text-rs-muted">{{ __('Jalur terpendek') }}</dt><dd class="rs-display rs-num text-4xl text-rs-z9 leading-none mt-1">{{ $n($shortest->distance_km, 1) }} <span class="text-xl">km</span></dd></div>
            @endif
            @if($hikers > 0)
            <div><dt class="text-sm text-rs-muted">{{ __('Pendaki bersertifikat') }}</dt><dd class="rs-display rs-num text-4xl text-rs-z9 leading-none mt-1">{{ $n($hikers) }}</dd></div>
            @endif
        </dl>

        <section aria-labelledby="routes-title">
            <h2 id="routes-title" class="rs-display uppercase text-[clamp(2rem,6vw,3rem)] leading-[0.95] text-rs-z9">{{ __('Jalur pendakian') }}</h2>
            <ol class="mt-5 space-y-4">
                @foreach($routes as $route)
                <li class="rs-card p-4 sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                        <div class="min-w-0">
                            <h3 class="text-xl font-bold text-rs-ink [overflow-wrap:anywhere]"><a href="{{ route('routes.show', $route) }}" class="hover:underline underline-offset-4">{{ $route->name }}</a></h3>
                            <p class="mt-1 text-sm text-rs-muted">{{ implode(', ', array_filter([$route->basecamp_name ? (\Illuminate\Support\Str::startsWith(mb_strtolower($route->basecamp_name), 'basecamp') ? $route->basecamp_name : __('Basecamp :name', ['name' => $route->basecamp_name])) : null, $route->regency])) }}</p>
                        </div>
                        <p class="flex flex-wrap gap-2">
                            <span class="inline-flex items-center rounded px-2 py-0.5 text-sm font-semibold {{ $tone[$route->difficulty_level] ?? '' }}">{{ __($route->difficulty_level) }}</span>
                            @if($routes->count() > 1 && $route->is($shortest))<span class="rs-chip rs-chip-plain">{{ __('Paling pendek') }}</span>@endif
                            @if($routes->count() > 1 && $route->is($gentlest))<span class="rs-chip rs-chip-plain">{{ __('Paling landai') }}</span>@endif
                        </p>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-x-6 gap-y-3 border-t border-rs-line pt-3">
                        <div><dt class="text-sm text-rs-muted">{{ __('Jarak') }}</dt><dd class="rs-display rs-num text-2xl text-rs-z9 leading-none mt-1">{{ $n($route->distance_km, 1) }} km</dd></div>
                        <div><dt class="text-sm text-rs-muted">{{ __('Total tanjakan') }}</dt><dd class="rs-display rs-num text-2xl text-rs-z9 leading-none mt-1">{{ $n($route->elevation_gain_m) }} m</dd></div>
                        <div><dt class="text-sm text-rs-muted">{{ $route->duration_label }}</dt><dd class="rs-display rs-num text-2xl text-rs-z9 leading-none mt-1">{{ $n($route->naismith_duration_hour, 1) }} {{ __('jam') }}</dd></div>
                        <div><dt class="text-sm text-rs-muted">{{ __('Kemiringan rata-rata') }}</dt><dd class="rs-display rs-num text-2xl text-rs-z9 leading-none mt-1">{{ $n($route->average_grade_pct, 1) }}%</dd></div>
                    </dl>
                    @if($route->best_season || $route->entry_fee)
                    <p class="mt-3 text-sm text-rs-ink leading-relaxed">
                        @if($route->best_season)<span class="text-rs-muted">{{ __('Musim terbaik') }}:</span> {{ $route->best_season }}@endif
                        @if($route->best_season && $route->entry_fee) · @endif
                        @if($route->entry_fee)<span class="text-rs-muted">{{ __('Tiket masuk') }}:</span> {{ is_numeric($route->entry_fee) ? 'Rp ' . number_format($route->entry_fee, 0, ',', '.') : $route->entry_fee }}@endif
                    </p>
                    @endif
                    <a href="{{ route('routes.show', $route) }}" class="mt-3 inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Lihat peta dan detail jalur') }}</a>
                </li>
                @endforeach
            </ol>
            <p class="mt-4 text-sm text-rs-muted leading-relaxed">{{ __('Angka dihitung dari file GPX tiap jalur. Waktu memakai rumus Naismith dan belum termasuk istirahat. Kuota, penutupan jalur, dan aturan booking tidak ada di sini: cek ke pengelola gunung sebelum berangkat.') }}</p>
        </section>

        <section class="rs-card p-5 sm:p-7 grid md:grid-cols-12 gap-x-10 gap-y-4 items-center" aria-labelledby="mountain-cert-title">
            <div class="md:col-span-8 min-w-0">
                <h2 id="mountain-cert-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Sudah mendaki :name?', ['name' => $mountain['name']]) }}</h2>
                <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Kirim satu foto dirimu di sana. Setelah admin meninjau, kamu mendapat sertifikat dan badge :name di profilmu.', ['name' => $mountain['name']]) }}</p>
            </div>
            <div class="md:col-span-4 md:text-right">
                <a href="{{ route('certificates.create') }}" class="rs-btn w-full sm:w-auto">{{ __('Ajukan sertifikat') }}</a>
            </div>
        </section>

        @if($nearby)
        <section aria-labelledby="nearby-title">
            <h2 id="nearby-title" class="rs-display uppercase text-[clamp(2rem,6vw,3rem)] leading-[0.95] text-rs-z9">{{ __('Gunung terdekat') }}</h2>
            <ul class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach($nearby as $other)
                <li>
                    <a href="{{ route('mountains.show', $other['slug']) }}" class="rs-card block h-full p-4 hover:border-rs-z7 transition-colors">
                        <span class="block font-bold text-rs-ink leading-tight [overflow-wrap:anywhere]">{{ $other['name'] }}</span>
                        <span class="mt-1 block text-sm text-rs-muted">{{ __('sekitar :km km', ['km' => $n($other['km'])]) }}@if($other['highest_m']) · {{ $n($other['highest_m']) }} mdpl @endif</span>
                    </a>
                </li>
                @endforeach
            </ul>
            <p class="mt-3 text-sm text-rs-muted">{{ __('Jarak garis lurus antar titik awal jalur, bukan jarak tempuh di jalan.') }}</p>
        </section>
        @endif
    </div>
</div>
@endsection
