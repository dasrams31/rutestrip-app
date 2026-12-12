@extends('layouts.app')

@section('title', $certificate->isApproved()
    ? __('Sertifikat pendakian :name', ['name' => $certificate->hiker_name])
    : __('Pengajuan sertifikat :code', ['code' => $certificate->code]))
@section('robots', 'noindex')

@php
    $isEn = app()->getLocale() === 'en';
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, $isEn ? '.' : ',', $isEn ? ',' : '.');
    $url = route('certificates.show', $certificate);
    $shown = preg_replace('#^https?://#', '', $url);
@endphp

@section('content')
@include('partials.rs-kit')
<style>
    .rs-cert { background: #fbfaf5; border: 10px solid #053b30; outline: 1px solid #053b30; outline-offset: -18px; color: #14261f; }
    .rs-cert-name { font-size: clamp(2.25rem, 7vw, 4.25rem); line-height: .95; }
    .rs-cert-route { font-size: clamp(1.5rem, 4.2vw, 2.5rem); line-height: 1; }
    @media print {
        @page { size: A4 landscape; margin: 8mm; }
        body * { visibility: hidden !important; }
        .rs-cert, .rs-cert * { visibility: visible !important; }
        .rs-cert { position: absolute; left: 0; top: 0; width: 100%; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
<div class="rs-app">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        @unless($certificate->isApproved())
        <section class="rs-card p-5 sm:p-7 mb-8" role="status">
            <h1 class="rs-display uppercase text-3xl text-rs-z9 leading-none">
                {{ $certificate->status === \App\Models\Certificate::REJECTED ? __('Pengajuan ditolak') : __('Menunggu ditinjau admin') }}
            </h1>
            <p class="mt-3 text-rs-ink leading-relaxed">
                {{ $certificate->status === \App\Models\Certificate::REJECTED
                    ? __('Sertifikat ini tidak terbit. Kamu bisa menghapusnya lalu mengajukan lagi dengan foto lain.')
                    : __('Sertifikat belum terbit. Halaman ini baru bisa dibuka orang lain setelah admin menyetujuinya.') }}
            </p>
            @if($certificate->review_note)
            <p class="mt-2 text-rs-ink"><span class="text-rs-muted">{{ __('Catatan admin') }}:</span> {{ $certificate->review_note }}</p>
            @endif
            <dl class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <div><dt class="text-rs-muted">{{ __('Jalur') }}</dt><dd class="font-semibold [overflow-wrap:anywhere]">{{ $certificate->route_name }}</dd></div>
                <div><dt class="text-rs-muted">{{ __('Nama di sertifikat') }}</dt><dd class="font-semibold [overflow-wrap:anywhere]">{{ $certificate->hiker_name }}</dd></div>
                <div><dt class="text-rs-muted">{{ __('Tanggal pendakian') }}</dt><dd class="font-semibold">{{ $certificate->hiked_on->translatedFormat('j F Y') }}</dd></div>
            </dl>
            <img src="{{ $certificate->photoUrl() }}" alt="{{ __('Foto yang kamu kirim') }}" class="mt-5 w-full max-w-md rounded-lg border border-rs-line">
        </section>
        @else
        <article class="rs-cert p-7 sm:p-12" aria-labelledby="cert-title">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <p class="flex items-center gap-3">
                    <img src="{{ asset('images/icons/icon-192.png') }}" alt="" width="44" height="44" class="w-11 h-11 rounded-lg">
                    <span class="rs-display text-3xl text-[#053b30] leading-none">RuteStrip</span>
                </p>
                <p class="text-sm text-right"><span class="block text-[#4b5d55]">{{ __('Kode sertifikat') }}</span><span class="rs-num font-bold text-[#053b30]">{{ $certificate->code }}</span></p>
            </header>

            <div class="mt-8 sm:mt-10 grid grid-cols-1 {{ $certificate->photo_public ? 'md:grid-cols-12' : '' }} gap-8 items-center">
                <div class="{{ $certificate->photo_public ? 'md:col-span-7' : '' }} min-w-0">
                    <p id="cert-title" class="rs-display uppercase tracking-wide text-xl sm:text-2xl text-[#047857] leading-none">{{ __('Sertifikat pendakian') }}</p>
                    <p class="mt-6 text-[#4b5d55]">{{ __('Diberikan kepada') }}</p>
                    <p class="rs-display uppercase rs-cert-name text-[#053b30] [overflow-wrap:anywhere]">{{ $certificate->hiker_name }}</p>
                    <p class="mt-5 text-[#4b5d55]">{{ __('yang telah mendaki') }}</p>
                    <p class="rs-display uppercase rs-cert-route text-[#14261f] [overflow-wrap:anywhere]">{{ $certificate->route_name }}</p>
                    <p class="mt-3 text-lg">{{ __('pada :date', ['date' => $certificate->hiked_on->translatedFormat('j F Y')]) }}@if($certificate->team_name), {{ __('bersama :team', ['team' => $certificate->team_name]) }}@endif</p>

                    @if($certificate->quote)
                    <blockquote class="mt-5 border-l-4 border-[#047857] pl-4 text-lg italic leading-snug text-[#14261f] [overflow-wrap:anywhere]">&ldquo;{{ $certificate->quote }}&rdquo;</blockquote>
                    @endif

                    @if($certificate->summit_elevation_m || ($route && ($route->distance_km || $route->elevation_gain_m)))
                    <dl class="mt-6 flex flex-wrap gap-x-8 gap-y-3 border-t border-[#dcd8c9] pt-4">
                        @if($certificate->summit_elevation_m)
                        <div><dt class="text-sm text-[#4b5d55]">{{ __('Ketinggian puncak') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none">{{ $n($certificate->summit_elevation_m) }} mdpl</dd></div>
                        @endif
                        @if($route?->distance_km)
                        <div><dt class="text-sm text-[#4b5d55]">{{ __('Panjang jalur') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none">{{ $n($route->distance_km, 1) }} km</dd></div>
                        @endif
                        @if($route?->elevation_gain_m)
                        <div><dt class="text-sm text-[#4b5d55]">{{ __('Total tanjakan') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none">{{ $n($route->elevation_gain_m) }} m</dd></div>
                        @endif
                    </dl>
                    @endif
                </div>

                @if($certificate->photo_public)
                <figure class="md:col-span-5 min-w-0">
                    <img src="{{ $certificate->photoUrl() }}" alt="{{ __('Foto :name saat pendakian', ['name' => $certificate->hiker_name]) }}" class="w-full max-h-[26rem] object-cover rounded-lg border-4 border-white shadow">
                </figure>
                @endif
            </div>

            <footer class="mt-8 sm:mt-10 border-t border-[#dcd8c9] pt-4 text-sm text-[#4b5d55] leading-relaxed">
                <p>{{ __('Diterbitkan RuteStrip pada :date, berdasarkan foto pendakian yang dikirim pendaki dan ditinjau admin. Kenang-kenangan, bukan dokumen resmi pengelola gunung.', ['date' => $certificate->reviewed_at?->translatedFormat('j F Y')]) }}</p>
                <p class="mt-1">{{ __('Cek keaslian') }}: <span class="font-semibold text-[#053b30] break-all">{{ $shown }}</span></p>
            </footer>
        </article>

        <div class="mt-6 flex flex-wrap gap-3 print:hidden">
            <button type="button" class="rs-btn w-full sm:w-auto" onclick="window.print()">{{ __('Cetak atau simpan PDF') }}</button>
            <button type="button" class="rs-btn-ghost w-full sm:w-auto" data-copy="{{ $url }}" data-copied="{{ __('Tautan disalin') }}">{{ __('Salin tautan') }}</button>
            @if($certificate->hiking_route_id && $route)
            <a href="{{ route('routes.show', $route) }}" class="rs-btn-ghost w-full sm:w-auto">{{ __('Lihat jalurnya') }}</a>
            @endif
        </div>
        <p class="mt-4 text-sm text-rs-muted print:hidden">{{ __('Sertifikat asli selalu bisa dibuka di alamat di atas. Kalau halamannya tidak ada, sertifikat itu tidak diterbitkan RuteStrip atau sudah dihapus pemiliknya.') }}</p>
        @endunless

        <p class="mt-6 print:hidden"><a href="{{ $own ? route('certificates.create') : route('certificates.index') }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ $own ? __('Kembali ke sertifikatku') : __('Tentang sertifikat pendakian') }}</a></p>
    </div>
</div>

@push('scripts')
<script>
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var label = btn.textContent;
            var done = function () { btn.textContent = btn.dataset.copied; setTimeout(function () { btn.textContent = label; }, 2000); };
            if (navigator.clipboard) { navigator.clipboard.writeText(btn.dataset.copy).then(done); }
        });
    });
</script>
@endpush
@endsection
