@extends('layouts.app')

{{-- One page that names every RuteStrip service and sends the visitor to the right site.
     Lives on HUB_HOST (rutestrip.com) when set, otherwise at /layanan (HubController). --}}
@section('title', __('Semua layanan RuteStrip'))
@section('meta_description', __('RuteStrip dalam satu halaman: cari jalur pendakian gunung di Jawa, bandingkan jalur per gunung, aplikasi Android untuk rekam jejak dan peta offline, AI Chat, dan sertifikat pendakian.'))

@section('content')
@include('partials.rs-kit')
@php
    $isEn = app()->getLocale() === 'en';
    $num = fn ($v) => number_format((float) $v, 0, $isEn ? '.' : ',', $isEn ? ',' : '.');
@endphp
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'ItemList',
    'name' => __('Semua layanan RuteStrip'),
    'itemListElement' => collect($links)->values()->map(fn ($url, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $url])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<div class="rs-app">
    {{-- ================= HERO ================= --}}
    <section class="rs-on-dark bg-rs-z9 text-white" aria-labelledby="hub-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <p class="text-sm sm:text-base font-semibold text-[#a7f3d0]">RuteStrip</p>
            <h1 id="hub-title" class="rs-display mt-2 uppercase text-[clamp(2.5rem,9vw,4.75rem)] leading-[0.92] [text-wrap:balance] max-w-4xl">{{ __('Rencanakan pendakian gunung di Jawa dari satu tempat.') }}</h1>
            <p class="mt-5 max-w-2xl text-lg text-[#d1fae5] leading-relaxed">{{ __('RuteStrip punya situs pencarian jalur, aplikasi Android, AI Chat, dan sertifikat pendakian. Halaman ini menunjukkan mana yang kamu butuhkan dan membawamu ke sana.') }}</p>
            <div class="mt-8 flex flex-col sm:flex-row gap-3">
                <a href="{{ $links['search'] }}" class="rs-sign w-full sm:w-auto">{{ __('Cari jalur pendakian') }}</a>
                <a href="#layanan" class="rs-btn-ghost w-full sm:w-auto">{{ __('Lihat semua layanan') }}</a>
            </div>
        </div>
    </section>

    {{-- ================= SERVICES ================= --}}
    <section id="layanan" class="scroll-mt-20" aria-labelledby="services-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <h2 id="services-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9">{{ __('Layanan RuteStrip') }}</h2>

            {{-- The main one, wide: search and its numbers. --}}
            <article class="mt-8 rs-card overflow-hidden lg:grid lg:grid-cols-12" aria-labelledby="svc-search">
                <div class="lg:col-span-7 p-5 sm:p-8 min-w-0">
                    <p class="text-sm font-semibold text-rs-z7">rutestrip.ai.id</p>
                    <h3 id="svc-search" class="rs-display uppercase text-3xl sm:text-4xl leading-none text-rs-z9 mt-1">{{ __('Cari jalur pendakian') }}</h3>
                    <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Tulis yang kamu cari dengan kalimat biasa, misalnya "gunung untuk pemula dekat Semarang yang bisa sehari pulang". RuteStrip mencocokkannya dengan jalur yang ada, lalu menampilkan jarak, total tanjakan, perkiraan waktu, tingkat kesulitan, dan petanya.') }}</p>
                    <ul class="mt-4 space-y-2 text-rs-ink">
                        <li class="flex gap-2"><x-icon name="check" class="w-5 h-5 mt-0.5 shrink-0 text-rs-z7" /><span>{{ __('Angka tiap jalur dihitung dari file GPX, bukan perkiraan kasar.') }}</span></li>
                        <li class="flex gap-2"><x-icon name="check" class="w-5 h-5 mt-0.5 shrink-0 text-rs-z7" /><span>{{ __('Cuaca terkini dan laporan kondisi jalur dari pendaki di halaman jalur.') }}</span></li>
                        <li class="flex gap-2"><x-icon name="check" class="w-5 h-5 mt-0.5 shrink-0 text-rs-z7" /><span>{{ __('Bisa dipakai tanpa akun. Akun hanya perlu untuk ulasan, laporan, dan unggah GPX.') }}</span></li>
                    </ul>
                    <a href="{{ $links['search'] }}" class="rs-btn mt-6 w-full sm:w-auto">{{ __('Buka pencarian jalur') }}</a>
                </div>
                <dl class="lg:col-span-5 bg-rs-mist p-5 sm:p-8 grid grid-cols-2 lg:grid-cols-1 gap-6 content-center">
                    <div>
                        <dd class="rs-display rs-num text-6xl text-rs-z9 leading-none">{{ $num($routeCount) }}</dd>
                        <dt class="mt-1 text-rs-ink font-semibold">{{ __('jalur pendakian di Pulau Jawa') }}</dt>
                    </div>
                    <div>
                        <dd class="rs-display rs-num text-6xl text-rs-z9 leading-none">{{ $num($mountainCount) }}</dd>
                        <dt class="mt-1 text-rs-ink font-semibold">{{ __('gunung dan bukit') }}</dt>
                    </div>
                </dl>
            </article>

            <div class="mt-6 grid md:grid-cols-2 gap-6">
                @foreach([
                    ['mountains', 'mountain', 'rutestrip.ai.id/gunung', __('Bandingkan jalur per gunung'),
                        __('Satu halaman untuk tiap gunung. Semua jalurnya berdampingan, diurutkan dari yang paling ringan, lengkap dengan gunung terdekat.'),
                        __('Lihat daftar gunung')],
                    ['app', 'map', 'app.rutestrip.ai.id', __('Aplikasi Android'),
                        __('Untuk di jalur: rekam jejak perjalanan, peta offline, mode rombongan tanpa sinyal, dan tombol SOS.'),
                        __('Lihat aplikasi Android')],
                    ['chat', 'chat', 'chat.rutestrip.ai.id', __('AI Chat'),
                        __('Tanya soal jalur dengan bahasa sehari-hari dan dapat jawaban dari data jalur RuteStrip. Cocok kalau kamu belum tahu mau mulai dari mana.'),
                        __('Tanya AI Chat')],
                    ['certificate', 'shield-check', 'certificate.rutestrip.ai.id', __('Sertifikat pendakian'),
                        __('Kirim satu foto dirimu di gunung. Setelah admin meninjau, sertifikat terbit dengan kode yang bisa dicek siapa pun, plus badge dan gelar di profilmu.'),
                        __('Ajukan sertifikat')],
                ] as [$key, $icon, $host, $name, $desc, $cta])
                <article class="rs-card p-5 sm:p-6 flex flex-col min-w-0" aria-labelledby="svc-{{ $key }}">
                    <p class="flex items-center gap-2 text-sm font-semibold text-rs-z7 [overflow-wrap:anywhere]"><x-icon :name="$icon" class="w-5 h-5 shrink-0" />{{ $host }}</p>
                    <h3 id="svc-{{ $key }}" class="rs-display uppercase text-2xl sm:text-3xl leading-none text-rs-z9 mt-2">{{ $name }}</h3>
                    <p class="mt-3 text-rs-ink leading-relaxed">{{ $desc }}</p>
                    <a href="{{ $links[$key] }}" class="mt-auto pt-4 inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ $cta }}</a>
                </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= WHICH ONE ================= --}}
    <section class="bg-white" aria-labelledby="which-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 grid lg:grid-cols-12 gap-x-14 gap-y-8">
            <div class="lg:col-span-4 min-w-0">
                <h2 id="which-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9 [text-wrap:balance]">{{ __('Mulai dari mana?') }}</h2>
                <p class="mt-4 text-rs-ink leading-relaxed">{{ __('Pilih yang paling mirip dengan keadaanmu sekarang.') }}</p>
            </div>
            <dl class="lg:col-span-8 min-w-0 divide-y divide-rs-line border-y border-rs-line">
                @foreach([
                    [__('Belum tahu mau naik gunung apa'), __('Tulis keinginanmu di pencarian jalur: lama perjalanan, daerah, tingkat kesulitan.'), 'search', __('Cari jalur')],
                    [__('Sudah pilih gunung, bingung lewat jalur mana'), __('Buka halaman gunungnya dan bandingkan jarak, tanjakan, dan waktu tiap jalur.'), 'mountains', __('Daftar gunung')],
                    [__('Butuh peta dan rekaman perjalanan saat tidak ada sinyal'), __('Pasang aplikasi Android sebelum berangkat dan unduh petanya dulu.'), 'app', __('Aplikasi Android')],
                    [__('Mau tanya cepat tanpa membuka banyak halaman'), __('Tanya AI Chat, misalnya jalur mana yang cocok untuk pendaki pemula.'), 'chat', __('AI Chat')],
                    [__('Sudah turun gunung dan ingin punya buktinya'), __('Ajukan sertifikat pendakian dengan satu foto.'), 'certificate', __('Sertifikat')],
                ] as [$when, $what, $key, $label])
                <div class="py-4 sm:grid sm:grid-cols-12 sm:gap-4 sm:items-center">
                    <dt class="sm:col-span-5 font-bold text-rs-ink">{{ $when }}</dt>
                    <dd class="sm:col-span-5 mt-1 sm:mt-0 text-rs-ink leading-relaxed">{{ $what }}</dd>
                    <dd class="sm:col-span-2 mt-1 sm:mt-0 sm:text-right"><a href="{{ $links[$key] }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ $label }}</a></dd>
                </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ================= ABOUT ================= --}}
    <section aria-labelledby="about-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <h2 id="about-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9">{{ __('Tentang RuteStrip') }}</h2>
            <p class="mt-4 text-rs-ink leading-relaxed max-w-3xl">{{ __('RuteStrip berawal dari penelitian tentang pencarian jalur pendakian dengan bahasa sehari-hari. Cara kerjanya ditulis dalam artikel jurnal, dan perhitungannya bisa dijalankan ulang lewat notebook yang terbuka.') }}</p>
            <ul class="mt-4 flex flex-col sm:flex-row sm:flex-wrap gap-x-6 gap-y-1">
                <li><a href="https://doi.org/10.32520/stmsi.v15i4.6087" target="_blank" rel="noopener" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Baca artikel penelitiannya') }}</a></li>
                <li><a href="https://s.peka.ai.id/rutestrip-notebook" target="_blank" rel="noopener" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Buka notebook Colab') }}</a></li>
                <li><a href="https://www.threads.com/@rutestrip.ai.id" target="_blank" rel="noopener" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Ikuti di Threads') }}</a></li>
            </ul>
            <p class="mt-4 text-sm text-rs-muted leading-relaxed max-w-3xl">{{ __('Data jalur RuteStrip untuk perencanaan, bukan alat navigasi. Kuota, penutupan jalur, dan aturan booking tetap harus dicek ke pengelola gunung.') }}</p>
        </div>
    </section>
</div>
@endsection
