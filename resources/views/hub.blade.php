@extends('layouts.app')

{{-- RuteStrip Portal: one page that names every RuteStrip service and sends the visitor to
     the right site. Lives on HUB_HOST (rutestrip.com) when set, otherwise at /layanan
     (HubController). The services are laid out along a hike: before, on the trail, after. --}}
@section('title', __('RuteStrip Portal: semua layanan RuteStrip'))
@section('meta_description', __('RuteStrip Portal: pintu ke semua layanan RuteStrip. Cari jalur pendakian gunung di Jawa, bandingkan jalur per gunung, aplikasi Android untuk rekam jejak dan peta offline, AI Chat, dan sertifikat pendakian.'))

@section('content')
@include('partials.rs-kit')
@php
    $isEn = app()->getLocale() === 'en';
    $num = fn ($v) => number_format((float) $v, 0, $isEn ? '.' : ',', $isEn ? ',' : '.');
    // The signpost in the hero: one plank per service, in the order of a hike.
    $planks = [
        ['search', __('Cari jalur'), 'rutestrip.ai.id'],
        ['mountains', __('Jalur per gunung'), 'rutestrip.ai.id/gunung'],
        ['chat', __('AI Chat'), 'chat.rutestrip.ai.id'],
        ['app', __('Aplikasi Android'), 'app.rutestrip.ai.id'],
        ['certificate', __('Sertifikat'), 'certificate.rutestrip.ai.id'],
    ];
@endphp
<style>
    /* Signpost planks: a notch on the right, like a trail sign pointing the way. */
    .rs-plank { clip-path: polygon(0 0, calc(100% - 18px) 0, 100% 50%, calc(100% - 18px) 100%, 0 100%); }
    /* The trail: a dashed line down the page with a marker at each stage. */
    .rs-trail { border-left: 2px dashed rgb(4 120 87 / .45); }
    .rs-trail-mark { position: absolute; left: -11px; top: .2rem; width: 20px; height: 20px; border-radius: 9999px; background: #FCD34D; border: 3px solid #053b30; }
</style>
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'ItemList',
    'name' => 'RuteStrip Portal',
    'itemListElement' => collect($links)->values()->map(fn ($url, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $url])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<div class="rs-app">
    {{-- ================= HERO ================= --}}
    <section class="rs-on-dark relative overflow-hidden bg-rs-z9 text-white -mt-4" aria-labelledby="hub-title">
        @include('partials.rs-contours', ['seed' => 23, 'tone' => 'dark', 'class' => 'absolute inset-0 w-full h-full pointer-events-none', 'peaks' => [[930, 150, 14], [250, 430, 9], [1180, 420, 6]]])
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-10 sm:pt-20 sm:pb-14 grid lg:grid-cols-12 gap-x-12 gap-y-10 items-center">
            <div class="lg:col-span-7 min-w-0">
                <p class="inline-flex items-center gap-2 rounded bg-rs-sun px-2.5 py-1 text-sm font-bold text-rs-z9">RuteStrip Portal</p>
                <h1 id="hub-title" class="rs-display mt-4 uppercase text-[clamp(2.6rem,9.5vw,5.25rem)] leading-[0.9] [text-wrap:balance]">{{ __('Rencanakan pendakian gunung di Jawa dari satu tempat.') }}</h1>
                <p class="mt-5 max-w-xl text-lg text-[#d1fae5] leading-relaxed">{{ __('RuteStrip punya situs pencarian jalur, aplikasi Android, AI Chat, dan sertifikat pendakian. Portal ini menunjukkan mana yang kamu butuhkan dan membawamu ke sana.') }}</p>
                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <a href="{{ $links['search'] }}" class="rs-sign w-full sm:w-auto">{{ __('Cari jalur pendakian') }}</a>
                    <a href="#perjalanan" class="rs-btn-ghost w-full sm:w-auto">{{ __('Lihat semua layanan') }}</a>
                </div>
            </div>

            {{-- Signpost: every service as a plank, pointing to its site. --}}
            <nav class="lg:col-span-5 min-w-0" aria-label="{{ __('Layanan RuteStrip') }}">
                <ul class="space-y-2.5 lg:pl-6 lg:border-l-4 lg:border-[#a7f3d0]/40">
                    @foreach($planks as [$key, $name, $host])
                    <li>
                        <a href="{{ $links[$key] }}" class="rs-plank group flex items-center justify-between gap-3 min-h-[56px] pl-4 pr-8 py-2 {{ $loop->first ? 'bg-rs-sun text-rs-z9 hover:bg-[#fde68a]' : 'bg-white/10 text-white hover:bg-white/20' }} transition-colors">
                            <span class="rs-display uppercase text-2xl leading-none">{{ $name }}</span>
                            <span class="rs-num text-sm font-semibold {{ $loop->first ? 'text-rs-z9' : 'text-[#a7f3d0]' }} [overflow-wrap:anywhere] text-right">{{ $host }}</span>
                        </a>
                    </li>
                    @endforeach
                </ul>
            </nav>
        </div>

        {{-- The numbers, read off like spot heights on a map. --}}
        <div class="relative border-t border-white/15">
            <dl class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 grid grid-cols-3 gap-4">
                @foreach([
                    [$num($routeCount), __('jalur pendakian')],
                    [$num($mountainCount), __('gunung dan bukit')],
                    [$num($provinceCount), __('provinsi')],
                ] as [$value, $label])
                <div class="min-w-0">
                    <dd class="rs-display rs-num text-4xl sm:text-6xl leading-none text-rs-sun">{{ $value }}</dd>
                    <dt class="mt-1 text-sm sm:text-base font-semibold text-[#d1fae5]">{{ $label }}</dt>
                </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ================= THE HIKE, STAGE BY STAGE ================= --}}
    <section id="perjalanan" class="scroll-mt-20" aria-labelledby="journey-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <div class="max-w-3xl">
                <h2 id="journey-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.5rem)] leading-[0.95] text-rs-z9 [text-wrap:balance]">{{ __('Dari rencana sampai turun gunung.') }}</h2>
                <p class="mt-4 text-lg text-rs-ink leading-relaxed">{{ __('Tiap layanan RuteStrip dipakai di tahap pendakian yang berbeda. Ikuti jalurnya dari atas ke bawah.') }}</p>
            </div>

            <ol class="mt-10 ml-2.5 sm:ml-3">
                {{-- ---------- Stage 1 ---------- --}}
                <li class="rs-trail relative pl-6 sm:pl-10 pb-14">
                    <span class="rs-trail-mark" aria-hidden="true"></span>
                    <p class="rs-display uppercase text-2xl leading-none text-rs-z7"><span class="rs-num">01</span> · {{ __('Sebelum berangkat') }}</p>

                    <article class="mt-5 rs-card overflow-hidden lg:grid lg:grid-cols-12" aria-labelledby="svc-search">
                        <div class="lg:col-span-7 p-5 sm:p-8 min-w-0">
                            <p class="flex items-center gap-2 text-sm font-semibold text-rs-z7"><x-icon name="search" class="w-5 h-5 shrink-0" />rutestrip.ai.id</p>
                            <h3 id="svc-search" class="rs-display uppercase text-3xl sm:text-5xl leading-none text-rs-z9 mt-2">{{ __('Cari jalur pendakian') }}</h3>
                            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Tulis yang kamu cari dengan kalimat biasa. RuteStrip mencocokkannya dengan jalur yang ada, lalu menampilkan jarak, total tanjakan, perkiraan waktu, tingkat kesulitan, dan petanya.') }}</p>
                            <ul class="mt-4 space-y-2 text-rs-ink">
                                <li class="flex gap-2"><x-icon name="check" class="w-5 h-5 mt-0.5 shrink-0 text-rs-z7" /><span>{{ __('Angka tiap jalur dihitung dari file GPX, bukan perkiraan kasar.') }}</span></li>
                                <li class="flex gap-2"><x-icon name="check" class="w-5 h-5 mt-0.5 shrink-0 text-rs-z7" /><span>{{ __('Cuaca terkini dan laporan kondisi jalur dari pendaki di halaman jalur.') }}</span></li>
                                <li class="flex gap-2"><x-icon name="check" class="w-5 h-5 mt-0.5 shrink-0 text-rs-z7" /><span>{{ __('Rencana pendakian di tiap jalur: jam berangkat, jam balik paling lambat, dan daftar bawaan.') }}</span></li>
                                <li class="flex gap-2"><x-icon name="check" class="w-5 h-5 mt-0.5 shrink-0 text-rs-z7" /><span>{{ __('Medan 3D di tiap jalur, bisa direkam jadi video.') }}</span></li>
                                <li class="flex gap-2"><x-icon name="check" class="w-5 h-5 mt-0.5 shrink-0 text-rs-z7" /><span>{{ __('Bisa dipakai tanpa akun. Akun hanya perlu untuk ulasan, laporan, dan unggah GPX.') }}</span></li>
                            </ul>
                            <a href="{{ $links['search'] }}" class="rs-btn mt-6 w-full sm:w-auto">{{ __('Buka pencarian jalur') }}</a>
                        </div>
                        {{-- What a search looks like: the visitor's own words, on map paper. --}}
                        <div class="lg:col-span-5 relative overflow-hidden bg-[#ecfdf5] p-5 sm:p-8 flex flex-col justify-center gap-3 border-t lg:border-t-0 lg:border-l border-rs-line">
                            @include('partials.rs-contours', ['seed' => 4, 'tone' => 'light', 'class' => 'absolute inset-0 w-full h-full pointer-events-none', 'peaks' => [[1000, 220, 11]]])
                            <p class="relative text-sm font-semibold text-rs-z9">{{ __('Contoh yang bisa kamu tulis') }}</p>
                            @foreach([
                                __('gunung untuk pemula dekat Semarang yang bisa sehari pulang'),
                                __('jalur landai dengan pemandangan sabana'),
                                __('pendakian dua hari di Jawa Timur di atas 3.000 mdpl'),
                            ] as $example)
                            <p class="relative rounded-lg bg-white border-2 border-rs-z9/15 px-4 py-3 font-semibold text-rs-ink leading-snug">{{ $example }}</p>
                            @endforeach
                        </div>
                    </article>

                    <div class="mt-5 grid md:grid-cols-2 gap-5">
                        @foreach([
                            ['mountains', 'mountain', 'rutestrip.ai.id/gunung', __('Bandingkan jalur per gunung'),
                                __('Satu halaman untuk tiap gunung. Semua jalurnya berdampingan, diurutkan dari yang paling ringan, lengkap dengan gunung terdekat.'),
                                __('Lihat daftar gunung')],
                            ['chat', 'chat', 'chat.rutestrip.ai.id', __('AI Chat'),
                                __('Tanya soal jalur dengan bahasa sehari-hari dan dapat jawaban dari data jalur RuteStrip. Cocok kalau kamu belum tahu mau mulai dari mana.'),
                                __('Tanya AI Chat')],
                        ] as [$key, $icon, $host, $name, $desc, $cta])
                        <article class="rs-card p-5 sm:p-6 flex flex-col min-w-0 border-t-4 border-t-rs-z7" aria-labelledby="svc-{{ $key }}">
                            <p class="flex items-center gap-2 text-sm font-semibold text-rs-z7 [overflow-wrap:anywhere]"><x-icon :name="$icon" class="w-5 h-5 shrink-0" />{{ $host }}</p>
                            <h3 id="svc-{{ $key }}" class="rs-display uppercase text-2xl sm:text-3xl leading-none text-rs-z9 mt-2">{{ $name }}</h3>
                            <p class="mt-3 text-rs-ink leading-relaxed">{{ $desc }}</p>
                            <a href="{{ $links[$key] }}" class="mt-auto pt-4 inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ $cta }}</a>
                        </article>
                        @endforeach
                    </div>
                </li>

                {{-- ---------- Stage 2 ---------- --}}
                <li class="rs-trail relative pl-6 sm:pl-10 pb-14">
                    <span class="rs-trail-mark" aria-hidden="true"></span>
                    <p class="rs-display uppercase text-2xl leading-none text-rs-z7"><span class="rs-num">02</span> · {{ __('Di jalur') }}</p>

                    <article class="rs-on-dark mt-5 relative overflow-hidden rounded-xl bg-rs-z9 text-white p-5 sm:p-8" aria-labelledby="svc-app">
                        @include('partials.rs-contours', ['seed' => 15, 'tone' => 'dark', 'class' => 'absolute inset-0 w-full h-full pointer-events-none', 'peaks' => [[1040, 200, 12]]])
                        <div class="relative grid lg:grid-cols-12 gap-x-10 gap-y-6 items-center">
                            <div class="lg:col-span-6 min-w-0">
                                <p class="flex items-center gap-2 text-sm font-semibold text-[#a7f3d0]"><x-icon name="map" class="w-5 h-5 shrink-0" />app.rutestrip.ai.id</p>
                                <h3 id="svc-app" class="rs-display uppercase text-3xl sm:text-5xl leading-none mt-2">{{ __('Aplikasi Android') }}</h3>
                                <p class="mt-3 text-[#d1fae5] leading-relaxed">{{ __('Sinyal sering hilang begitu masuk hutan. Aplikasinya dibuat untuk keadaan itu: pasang dan unduh petanya sebelum berangkat.') }}</p>
                                <a href="{{ $links['app'] }}" class="rs-sign mt-6 w-full sm:w-auto">{{ __('Lihat aplikasi Android') }}</a>
                            </div>
                            <ul class="lg:col-span-6 min-w-0 grid grid-cols-2 gap-3">
                                @foreach([
                                    [__('Rekam jejak'), __('GPS terus mencatat walau layar HP mati.')],
                                    [__('Peta offline'), __('Buka lagi jalurnya di gunung, tanpa sinyal.')],
                                    [__('Mode rombongan'), __('Kirim pesan ke teman serombongan lewat Bluetooth dan Wi-Fi.')],
                                    [__('Putar ulang 3D'), __('Setelah turun, lihat jejakmu bergerak di atas medan 3D.')],
                                ] as [$feature, $what])
                                <li class="rounded-lg bg-white/10 border border-white/20 p-3 sm:p-4 min-w-0">
                                    <p class="rs-display uppercase text-xl leading-none text-rs-sun">{{ $feature }}</p>
                                    <p class="mt-1.5 text-sm text-[#d1fae5] leading-snug">{{ $what }}</p>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                    </article>

                    {{-- For the people at home: open the position a hiker shares from the app. --}}
                    <article class="mt-5 rs-card p-5 sm:p-8 grid lg:grid-cols-12 gap-x-10 gap-y-6 items-center border-t-4 border-t-rs-z7" aria-labelledby="svc-track">
                        <div class="lg:col-span-6 min-w-0">
                            <p class="flex items-center gap-2 text-sm font-semibold text-rs-z7 [overflow-wrap:anywhere]"><x-icon name="location-marker" class="w-5 h-5 shrink-0" />rutestrip.ai.id/lacak</p>
                            <h3 id="svc-track" class="rs-display uppercase text-3xl sm:text-5xl leading-none text-rs-z9 mt-2">{{ __('Lacak pendaki') }}</h3>
                            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Pendaki bisa membagikan posisinya dari aplikasi. Keluarga atau petugas basecamp membuka tautannya dan melihat posisi terakhir di peta, tanpa akun dan tanpa memasang apa pun.') }}</p>
                            <p class="mt-2 text-rs-ink leading-relaxed">{{ __('Pendaki juga bisa mengisi jam rencana tiba di basecamp. Kalau jam itu lewat dan berbagi lokasi belum dihentikan, halaman lacak menampilkan peringatan.') }}</p>
                            <p class="mt-2 text-sm text-rs-muted leading-relaxed">{{ __('Posisi hanya terkirim saat HP pendaki dapat sinyal, jadi bisa tertinggal di gunung.') }}</p>
                        </div>
                        <form method="GET" action="{{ $links['track'] }}" class="lg:col-span-6 min-w-0">
                            <label for="hub-kode" class="rs-label">{{ __('Tautan atau kode lacak') }}</label>
                            <input type="text" name="kode" id="hub-kode" required maxlength="200" autocomplete="off" autocapitalize="off" spellcheck="false" class="rs-input" aria-describedby="hub-kode-hint">
                            <p id="hub-kode-hint" class="mt-2 text-sm text-rs-muted">{{ __('Tempel tautan yang dikirim pendakinya, misalnya lewat WhatsApp.') }}</p>
                            <div class="mt-4 flex flex-col sm:flex-row sm:items-center gap-x-5 gap-y-1">
                                <button type="submit" class="rs-btn w-full sm:w-auto"><x-icon name="search" class="w-5 h-5 shrink-0" /><span>{{ __('Buka peta lokasi') }}</span></button>
                                <a href="{{ $links['track'] }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Cara kerjanya') }}</a>
                            </div>
                        </form>
                    </article>
                </li>

                {{-- ---------- Stage 3 ---------- --}}
                <li class="relative pl-6 sm:pl-10">
                    <span class="rs-trail-mark" aria-hidden="true"></span>
                    <p class="rs-display uppercase text-2xl leading-none text-rs-z7"><span class="rs-num">03</span> · {{ __('Setelah turun') }}</p>

                    <article class="mt-5 rs-card p-5 sm:p-8 grid lg:grid-cols-12 gap-x-10 gap-y-8 items-center" aria-labelledby="svc-certificate">
                        <div class="lg:col-span-6 min-w-0">
                            <p class="flex items-center gap-2 text-sm font-semibold text-rs-z7 [overflow-wrap:anywhere]"><x-icon name="shield-check" class="w-5 h-5 shrink-0" />certificate.rutestrip.ai.id</p>
                            <h3 id="svc-certificate" class="rs-display uppercase text-3xl sm:text-5xl leading-none text-rs-z9 mt-2">{{ __('Sertifikat pendakian') }}</h3>
                            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Kirim satu foto dirimu di gunung. Setelah admin meninjau, sertifikat terbit dengan kode yang bisa dicek siapa pun, plus badge dan gelar di profilmu.') }}</p>
                            <a href="{{ $links['certificate'] }}" class="rs-btn mt-6 w-full sm:w-auto">{{ __('Ajukan sertifikat') }}</a>
                        </div>
                        <div class="lg:col-span-6 min-w-0 max-w-md lg:max-w-none">
                            @include('certificates._sample', ['tilt' => 'lg:-rotate-1', 'captionClass' => 'text-rs-muted'])
                        </div>
                    </article>
                </li>
            </ol>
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
                    [__('Keluarga di rumah ingin tahu posisimu di gunung'), __('Bagikan lokasi dari aplikasi, lalu kirim tautannya. Mereka membukanya di halaman lacak.'), 'track', __('Lacak pendaki')],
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

    {{-- ================= BLOG ================= --}}
    <section class="bg-rs-paper border-t border-rs-line" aria-labelledby="blog-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    <h2 id="blog-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9">{{ __('Dari blog RuteStrip') }}</h2>
                    <p class="mt-3 text-rs-ink leading-relaxed max-w-2xl">{{ __('Panduan jalur, persiapan mendaki, dan kabar dari RuteStrip.') }}</p>
                </div>
                <a href="{{ route('blog.index') }}" class="rs-btn-ghost">{{ __('Semua tulisan') }}</a>
            </div>
            @if($posts->isEmpty())
            <p class="mt-6 text-rs-muted">{{ __('Tulisan pertama sedang disiapkan.') }}</p>
            @else
            <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($posts as $p)
                <li class="min-w-0">
                    <article class="rs-card h-full overflow-hidden flex flex-col">
                        <a href="{{ route('blog.show', $p) }}" class="block relative overflow-hidden bg-rs-z9 aspect-[16/9]" tabindex="-1" aria-hidden="true">
                            @if($p->coverUrl())
                            <img src="{{ $p->coverUrl() }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover">
                            @else
                            @include('partials.rs-contours', ['seed' => 11 + $p->id, 'tone' => 'dark', 'class' => 'absolute inset-0 w-full h-full pointer-events-none', 'peaks' => [[900, 150, 10], [260, 360, 7]]])
                            @endif
                        </a>
                        <div class="p-5 flex flex-col grow">
                            <p class="text-sm text-rs-muted"><time datetime="{{ $p->published_at->toDateString() }}">{{ $p->published_at->translatedFormat('j F Y') }}</time></p>
                            <h3 class="rs-display uppercase text-3xl leading-[0.95] mt-2 text-rs-z9 [overflow-wrap:anywhere]"><a href="{{ route('blog.show', $p) }}" class="hover:underline underline-offset-4">{{ $p->title }}</a></h3>
                            <p class="mt-3 text-rs-ink leading-relaxed">{{ $p->summary(140) }}</p>
                        </div>
                    </article>
                </li>
                @endforeach
            </ul>
            @endif
        </div>
    </section>

    {{-- ================= DIRECTORY: every mountain and route in the list ================= --}}
    <section class="bg-white border-t border-rs-line" aria-labelledby="directory-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <h2 id="directory-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9 [text-wrap:balance]">{{ __('Daftar gunung dan jalur pendakian') }}</h2>
            <p class="mt-4 text-rs-ink leading-relaxed max-w-3xl">{{ __(':mountains gunung dan bukit dengan :routes jalur pendakian yang ada di RuteStrip. Ketuk nama gunung untuk membandingkan jalurnya, atau nama jalur untuk melihat peta, jarak, dan tanjakannya.', ['mountains' => $num($mountainCount), 'routes' => $num($routeCount)]) }}</p>
            <ul class="mt-8 gap-x-10 sm:columns-2 lg:columns-3">
                @foreach($directory as $m)
                <li class="break-inside-avoid pb-5">
                    <h3 class="font-bold text-rs-ink"><a href="{{ $m['url'] }}" class="inline-flex items-center min-h-[44px] text-rs-z9 underline underline-offset-4 decoration-rs-z7 [overflow-wrap:anywhere]">{{ $m['name'] }}</a></h3>
                    <ul class="border-l-2 border-rs-line pl-3">
                        @foreach($m['routes'] as $r)
                        <li><a href="{{ $r['url'] }}" class="inline-flex items-center min-h-[40px] text-[0.9375rem] text-rs-z7 hover:underline underline-offset-4 [overflow-wrap:anywhere]">{{ $r['name'] }}</a></li>
                        @endforeach
                    </ul>
                </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- ================= ABOUT ================= --}}
    <section class="relative overflow-hidden" aria-labelledby="about-title">
        @include('partials.rs-contours', ['seed' => 31, 'tone' => 'light', 'class' => 'absolute inset-0 w-full h-full pointer-events-none', 'peaks' => [[1060, 230, 10]]])
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <h2 id="about-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9">{{ __('Tentang RuteStrip') }}</h2>
            <p class="mt-4 text-rs-ink leading-relaxed max-w-3xl">{{ __('RuteStrip berawal dari penelitian tentang pencarian jalur pendakian dengan bahasa sehari-hari. Cara kerjanya ditulis dalam artikel jurnal, dan perhitungannya bisa dijalankan ulang lewat notebook yang terbuka.') }}</p>
            <ul class="mt-4 flex flex-col sm:flex-row sm:flex-wrap gap-x-6 gap-y-1">
                <li><a href="https://doi.org/10.32520/stmsi.v15i4.6087" target="_blank" rel="noopener" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Baca artikel penelitiannya') }}</a></li>
                <li><a href="https://s.peka.ai.id/rutestrip-notebook" target="_blank" rel="noopener" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Buka notebook Colab') }}</a></li>
                <li><a href="https://www.threads.com/@rutestrip.ai.id" target="_blank" rel="noopener" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Ikuti di Threads') }}</a></li>
                <li><a href="https://www.tiktok.com/@rutestrip.ai.id" target="_blank" rel="noopener" class="inline-flex items-center gap-2 min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4"><svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>{{ __('Ikuti di TikTok') }}</a></li>
            </ul>
            <p class="mt-4 text-sm text-rs-muted leading-relaxed max-w-3xl">{{ __('Data jalur RuteStrip untuk perencanaan, bukan alat navigasi. Kuota, penutupan jalur, dan aturan booking tetap harus dicek ke pengelola gunung.') }}</p>
        </div>
    </section>
</div>
@endsection
