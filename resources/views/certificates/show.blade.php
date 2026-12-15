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
    // Print only: long text gets the tighter layout (see .is-tight).
    $tight = mb_strlen($certificate->hiker_name) > 22 || mb_strlen($certificate->route_name) > 34 || mb_strlen((string) $certificate->quote) > 90;
@endphp

@section('content')
@include('partials.rs-kit')
<style>
    .rs-cert { background: #fbfaf5; border: 10px solid #053b30; outline: 1px solid #053b30; outline-offset: -18px; color: #14261f; }
    .rs-cert-name { font-size: clamp(2.25rem, 7vw, 4.25rem); line-height: .95; }
    .rs-cert-route { font-size: clamp(1.5rem, 4.2vw, 2.5rem); line-height: 1; }
    /* Print: the certificate alone, on one page of whatever paper the person picks (A3, A4, A5,
       Letter; upright too, where a phone ignores the landscape hint). Every size below is a
       multiple of --u, one hundredth of the page width, so the whole sheet grows and shrinks with
       the paper and nothing is cut off. Its shape (1.55 : 1) is a little flatter than any of
       those papers lying on its side, so the height always fits as well. Browsers without
       container units fall back to a fixed A4 sheet. Everything else on the page is removed, not
       just hidden, so it cannot push a second page. */
    @media print {
        @page { size: landscape; margin: 8mm; }
        html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; min-height: 0 !important; }
        body > *:not(main), main > *:not(.rs-app), .rs-cert-page > *:not(.rs-cert) { display: none !important; }
        main, .rs-app, .rs-cert-page { display: block !important; margin: 0 !important; padding: 0 !important; max-width: none !important; min-height: 0 !important; background: #fff !important; }
        .rs-cert-page { --u: 2.81mm; }
        .rs-cert { width: 281mm; }
        @supports (width: 1cqw) {
            .rs-cert-page { container-type: inline-size; --u: 1cqw; }
            .rs-cert { width: 100%; }
        }
        .rs-cert {
            box-sizing: border-box; aspect-ratio: 1.55; overflow: hidden; margin: 0 auto;
            padding: calc(var(--u) * 3.4) calc(var(--u) * 4.4) !important;
            border-width: calc(var(--u) * 1.05); outline-width: calc(var(--u) * .12); outline-offset: calc(var(--u) * -1.95);
            display: flex; flex-direction: column; font-size: calc(var(--u) * 1.45); line-height: 1.35;
            break-inside: avoid; page-break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact;
        }
        .rs-cert > header { gap: calc(var(--u) * 1) !important; }
        .rs-cert > header > p:first-child { gap: calc(var(--u) * 1) !important; }
        .rs-cert > header img { width: calc(var(--u) * 4) !important; height: calc(var(--u) * 4) !important; border-radius: calc(var(--u) * .7) !important; }
        .rs-cert-brand { font-size: calc(var(--u) * 2.8) !important; }
        .rs-cert-code { font-size: calc(var(--u) * 1.25) !important; }
        .rs-cert-body { display: grid !important; grid-template-columns: 1fr; gap: calc(var(--u) * 3.2) !important; align-items: center; flex: 1 1 auto; min-height: 0; overflow: hidden; margin-top: calc(var(--u) * 1.4) !important; }
        .rs-cert-body.has-photo { grid-template-columns: 7fr 5fr; }
        .rs-cert-body > * { grid-column: auto !important; min-width: 0; }
        .rs-cert-body figure { display: flex; justify-content: center; }
        .rs-cert-body figure img {
            width: auto !important; height: auto !important; max-width: 100% !important; max-height: calc(var(--u) * 36) !important;
            object-fit: contain; border-width: calc(var(--u) * .4) !important; border-radius: calc(var(--u) * .7) !important; box-shadow: 0 0 0 calc(var(--u) * .08) #dcd8c9 !important;
        }
        .rs-cert-text > * { margin-top: calc(var(--u) * 1) !important; font-size: calc(var(--u) * 1.45) !important; }
        .rs-cert-text > :first-child, .rs-cert-text > .rs-cert-name, .rs-cert-text > .rs-cert-route { margin-top: 0 !important; }
        .rs-cert-text > .rs-cert-title { font-size: calc(var(--u) * 2.2) !important; }
        .rs-cert-text > .rs-cert-name { font-size: calc(var(--u) * 5) !important; }
        .rs-cert-text > .rs-cert-route { font-size: calc(var(--u) * 2.6) !important; }
        .rs-cert-text > .rs-cert-date, .rs-cert-text > blockquote { font-size: calc(var(--u) * 1.65) !important; }
        .rs-cert-text > blockquote { border-left-width: calc(var(--u) * .35) !important; padding-left: calc(var(--u) * 1.3) !important; }
        .rs-cert-text > dl { margin-top: calc(var(--u) * 1.7) !important; padding-top: calc(var(--u) * 1) !important; gap: calc(var(--u) * .8) calc(var(--u) * 2.8) !important; }
        .rs-cert-text > dl dt { font-size: calc(var(--u) * 1.25) !important; }
        .rs-cert-text > dl dd { font-size: calc(var(--u) * 2.7) !important; }
        /* Long name, route or quote: smaller type so the three still fit above the footer. */
        .rs-cert.is-tight .rs-cert-text > .rs-cert-name { font-size: calc(var(--u) * 3.4) !important; }
        .rs-cert.is-tight .rs-cert-text > .rs-cert-route { font-size: calc(var(--u) * 2) !important; }
        .rs-cert.is-tight .rs-cert-text > blockquote { font-size: calc(var(--u) * 1.3) !important; }
        .rs-cert.is-tight .rs-cert-text > dl dd { font-size: calc(var(--u) * 2.1) !important; }
        .rs-cert.is-tight .rs-cert-text > * { margin-top: calc(var(--u) * .7) !important; }
        .rs-cert.is-tight .rs-cert-text > :first-child, .rs-cert.is-tight .rs-cert-text > .rs-cert-name, .rs-cert.is-tight .rs-cert-text > .rs-cert-route { margin-top: 0 !important; }
        .rs-cert-foot { margin-top: calc(var(--u) * 1.3) !important; padding-top: calc(var(--u) * .9) !important; font-size: calc(var(--u) * 1.1) !important; line-height: 1.4 !important; }
        .rs-cert-foot > p { margin-top: calc(var(--u) * .3) !important; }
    }
</style>
<div class="rs-app">
    <div class="rs-cert-page max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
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
        <article class="rs-cert {{ $tight ? 'is-tight' : '' }} p-7 sm:p-12" aria-labelledby="cert-title">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <p class="flex items-center gap-3">
                    <img src="{{ asset('images/icons/icon-192.png') }}" alt="" width="44" height="44" class="w-11 h-11 rounded-lg">
                    <span class="rs-cert-brand rs-display text-3xl text-[#053b30] leading-none">RuteStrip</span>
                </p>
                <p class="rs-cert-code text-sm text-right"><span class="block text-[#4b5d55]">{{ __('Kode sertifikat') }}</span><span class="rs-num font-bold text-[#053b30]">{{ $certificate->code }}</span></p>
            </header>

            <div class="rs-cert-body {{ $certificate->photo_public ? 'has-photo' : '' }} mt-8 sm:mt-10 grid grid-cols-1 {{ $certificate->photo_public ? 'md:grid-cols-12' : '' }} gap-8 items-center">
                <div class="rs-cert-text {{ $certificate->photo_public ? 'md:col-span-7' : '' }} min-w-0">
                    <p id="cert-title" class="rs-cert-title rs-display uppercase tracking-wide text-xl sm:text-2xl text-[#047857] leading-none">{{ __('Sertifikat pendakian') }}</p>
                    <p class="mt-6 text-[#4b5d55]">{{ __('Diberikan kepada') }}</p>
                    <p class="rs-display uppercase rs-cert-name text-[#053b30] [overflow-wrap:anywhere]">{{ $certificate->hiker_name }}</p>
                    <p class="mt-5 text-[#4b5d55]">{{ __('yang telah mendaki') }}</p>
                    <p class="rs-display uppercase rs-cert-route text-[#14261f] [overflow-wrap:anywhere]">{{ $certificate->route_name }}</p>
                    <p class="rs-cert-date mt-3 text-lg">{{ __('pada :date', ['date' => $certificate->hiked_on->translatedFormat('j F Y')]) }}@if($certificate->team_name), {{ __('bersama :team', ['team' => $certificate->team_name]) }}@endif</p>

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
                    <img src="{{ $certificate->photoUrl() }}" alt="{{ __('Foto :name saat pendakian', ['name' => $certificate->hiker_name]) }}" class="block mx-auto w-auto h-auto max-w-full max-h-[26rem] rounded-lg border-4 border-white shadow">
                </figure>
                @endif
            </div>

            <footer class="rs-cert-foot mt-8 sm:mt-10 border-t border-[#dcd8c9] pt-4 text-sm text-[#4b5d55] leading-relaxed">
                <p>{{ __('Diterbitkan RuteStrip pada :date, berdasarkan foto pendakian yang dikirim pendaki dan ditinjau admin. Kenang-kenangan, bukan dokumen resmi pengelola gunung.', ['date' => $certificate->reviewed_at?->translatedFormat('j F Y')]) }}</p>
                <p class="mt-1">{{ __('Cek keaslian') }}: <span class="font-semibold text-[#053b30] break-all">{{ $shown }}</span></p>
            </footer>
        </article>

        <div class="mt-6 flex flex-wrap gap-3 print:hidden">
            <a href="{{ route('certificates.download', $certificate) }}" class="rs-btn w-full sm:w-auto" download><x-icon name="download" class="w-5 h-5" />{{ __('Unduh gambar (PNG)') }}</a>
            <a href="{{ route('certificates.download', ['certificate' => $certificate, 'format' => 'pdf']) }}" class="rs-btn-ghost w-full sm:w-auto" download><x-icon name="download" class="w-5 h-5" />{{ __('Unduh PDF') }}</a>
            <button type="button" class="rs-btn-ghost w-full sm:w-auto" onclick="window.print()" aria-describedby="cert-print-hint">{{ __('Cetak') }}</button>
            <button type="button" class="rs-btn-ghost w-full sm:w-auto" data-copy="{{ $url }}" data-copied="{{ __('Tautan disalin') }}">{{ __('Salin tautan') }}</button>
            @if($certificate->hiking_route_id && $route)
            <a href="{{ route('routes.show', $route) }}" class="rs-btn-ghost w-full sm:w-auto">{{ __('Lihat jalurnya') }}</a>
            @endif
        </div>
        <p id="cert-print-hint" class="mt-4 text-sm text-rs-muted print:hidden">{{ __('Unduhan berisi satu lembar sertifikat utuh. Kalau mencetak langsung, sertifikat menyesuaikan ukuran kertas yang kamu pilih (A3, A4, A5, Letter); pilih arah mendatar (landscape) supaya memenuhi kertas.') }}</p>
        <p class="mt-2 text-sm text-rs-muted print:hidden">{{ __('Sertifikat asli selalu bisa dibuka di alamat di atas. Kalau halamannya tidak ada, sertifikat itu tidak diterbitkan RuteStrip atau sudah dihapus pemiliknya.') }}</p>
        @if($badges)
        <section class="mt-10 print:hidden" aria-labelledby="cert-badges-title">
            <h2 id="cert-badges-title" class="rs-display uppercase text-2xl text-rs-z9 leading-none">{{ __('Badge pendaki ini') }}</h2>
            <p class="mt-2 text-sm text-rs-muted">{{ __('Dihitung dari semua sertifikat pendaki ini yang sudah terbit.') }}</p>
            <div class="mt-4">@include('certificates._badges', ['badges' => $badges])</div>
        </section>
        @endif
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
