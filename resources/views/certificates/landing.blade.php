@extends('layouts.app')

@section('title', __('Sertifikat pendakian'))
@section('meta_description', __('Sertifikat pendakian RuteStrip: kirim foto dirimu di gunung, admin meninjau, lalu sertifikat terbit dengan kode yang bisa dicek siapa pun.'))

@section('content')
@include('partials.rs-kit')
<div class="rs-app">
    {{-- ================= HERO ================= --}}
    <section class="rs-on-dark bg-rs-z9 text-white" aria-labelledby="cert-hero-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 grid lg:grid-cols-12 gap-x-14 gap-y-12 items-center">
            <div class="lg:col-span-7 min-w-0">
                <p class="text-sm sm:text-base font-semibold text-[#a7f3d0]">{{ __('Sertifikat pendakian RuteStrip') }}</p>
                <h1 id="cert-hero-title" class="rs-display mt-2 uppercase text-[clamp(2.5rem,9vw,4.75rem)] leading-[0.92] [text-wrap:balance]">{{ __('Sudah turun gunung? Ambil sertifikatnya.') }}</h1>
                <p class="mt-5 max-w-xl text-lg text-[#d1fae5] leading-relaxed">{{ __('Kirim satu foto dirimu di gunung itu. Admin meninjaunya, lalu sertifikat terbit dengan kode yang bisa dicek siapa pun.') }}</p>
                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('certificates.create') }}" class="rs-sign w-full sm:w-auto">{{ __('Ajukan sertifikat') }}</a>
                    <a href="#cek" class="rs-btn-ghost w-full sm:w-auto">{{ __('Cek kode sertifikat') }}</a>
                </div>
                <p class="mt-4 max-w-xl text-sm text-[#d1fae5] leading-relaxed">
                    {{ __('Pakai akun RuteStrip yang sama dengan situs, AI Chat, dan aplikasi Android.') }}
                    @if($mineCount > 0)
                    <a href="{{ route('certificates.create') }}" class="font-semibold text-white underline underline-offset-4">{{ __('Buka sertifikatku (:count)', ['count' => $mineCount]) }}</a>
                    @endif
                </p>
            </div>
            <div class="lg:col-span-5 min-w-0 max-w-md lg:max-w-none">
                @include('certificates._sample', ['tilt' => 'lg:rotate-1', 'captionClass' => 'text-[#d1fae5]'])
            </div>
        </div>
    </section>

    {{-- ================= NEWEST CERTIFICATES =================
         A slow-moving row of framed certificates: the newest issued ones whose hiker chose to
         show the photo. Built by the script below from the same list /terbaru returns, asked
         again every minute, so a certificate issued while the page is open appears by itself.
         Hidden until there are WALL_MIN of them. The row stops for people who asked for less
         motion, on hover, on keyboard focus, and with the button. --}}
    <section class="rs-wall bg-[#f3f1e7]" aria-labelledby="cert-wall-title" data-cert-wall data-feed="{{ route('certificates.latest') }}" data-min="{{ \App\Http\Controllers\CertificateController::WALL_MIN }}" @if(count($latest) < \App\Http\Controllers\CertificateController::WALL_MIN) hidden @endif>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 sm:pt-20">
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <div class="min-w-0">
                    <h2 id="cert-wall-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9">{{ __('Sertifikat yang baru terbit') }}</h2>
                    <p class="mt-3 max-w-2xl text-rs-ink leading-relaxed">{{ __('Dari pendaki yang memilih menampilkan fotonya. Ketuk bingkainya untuk membuka sertifikat aslinya.') }}</p>
                </div>
                <button type="button" class="rs-btn-ghost rs-btn-sm shrink-0" data-wall-toggle aria-pressed="false" data-pause="{{ __('Hentikan gerakan') }}" data-play="{{ __('Jalankan lagi') }}">{{ __('Hentikan gerakan') }}</button>
            </div>
        </div>
        <div class="rs-wall-view mt-8 pb-14 sm:pb-20" data-wall-view>
            <ul class="rs-wall-track" data-wall-track></ul>
        </div>
        <template data-wall-card>
            <li class="rs-wall-item">
                <a class="rs-wall-card" data-f="url">
                    <span class="rs-wall-photo"><img alt="" loading="lazy" decoding="async" data-f="photo"></span>
                    <span class="block mt-4 text-sm text-[#4b5d55]">{{ __('Diberikan kepada') }}</span>
                    <span class="block rs-display uppercase text-3xl leading-none text-[#053b30] [overflow-wrap:anywhere]" data-f="name"></span>
                    <span class="block mt-2 font-semibold text-[#14261f] [overflow-wrap:anywhere]" data-f="route"></span>
                    <span class="block text-sm text-[#4b5d55]" data-f="date"></span>
                    <span class="block mt-3 border-l-4 border-[#047857] pl-3 italic text-[#14261f] [overflow-wrap:anywhere]" data-f="quote"></span>
                    <span class="block mt-4 pt-3 border-t border-[#dcd8c9] text-xs rs-num font-bold text-[#053b30]" data-f="code"></span>
                </a>
            </li>
        </template>
    </section>
    <style>
        .rs-wall-view { overflow: hidden; }
        .rs-wall-track { display: flex; width: max-content; gap: 1.5rem; padding: .5rem 1.5rem; list-style: none; margin: 0; }
        .rs-wall-item { flex: none; width: min(19rem, 78vw); }
        .rs-wall-card { display: block; height: 100%; padding: 1.75rem 1.5rem 1.25rem; background: #fbfaf5; border: 8px solid #053b30; outline: 1px solid #053b30; outline-offset: -14px; text-decoration: none; }
        .rs-wall-card:hover { background: #fff; }
        .rs-wall-card:focus-visible { outline: 3px solid #f5b301; outline-offset: 3px; }
        .rs-wall-photo { display: flex; align-items: center; justify-content: center; height: 13rem; background: #e9e6d8; }
        .rs-wall-photo img { max-width: 100%; max-height: 100%; width: auto; height: auto; }
        @media (prefers-reduced-motion: no-preference) {
            .rs-wall.is-moving .rs-wall-track { animation: rs-wall var(--wall-time, 60s) linear infinite; }
            .rs-wall.is-moving .rs-wall-view:hover .rs-wall-track, .rs-wall.is-moving .rs-wall-view:focus-within .rs-wall-track { animation-play-state: paused; }
        }
        .rs-wall:not(.is-moving) .rs-wall-view { overflow-x: auto; }
        @keyframes rs-wall { to { transform: translateX(-50%); } }
    </style>
    <script>
    (function () {
        var wall = document.querySelector('[data-cert-wall]');
        if (!wall) return;
        var track = wall.querySelector('[data-wall-track]');
        var card = wall.querySelector('[data-wall-card]');
        var toggle = wall.querySelector('[data-wall-toggle]');
        var min = Number(wall.dataset.min);
        var still = window.matchMedia('(prefers-reduced-motion: reduce)');
        var paused = false;
        var shown = '';

        function item(c, copy) {
            var li = card.content.firstElementChild.cloneNode(true);
            li.querySelectorAll('[data-f]').forEach(function (el) {
                var value = c[el.dataset.f];
                if (el.dataset.f === 'url') { el.href = value; el.setAttribute('aria-label', c.name + ', ' + c.route); }
                else if (el.dataset.f === 'photo') el.src = value;
                else if (el.dataset.f === 'quote') { if (value) el.textContent = '\u201C' + value + '\u201D'; else el.remove(); }
                else el.textContent = value;
            });
            if (copy) { // second half of the loop: seen, but not read out or tabbed to twice
                li.setAttribute('aria-hidden', 'true');
                li.querySelector('a').tabIndex = -1;
            }
            return li;
        }

        function draw(list) {
            var key = list.map(function (c) { return c.code; }).join(',');
            wall.hidden = list.length < min;
            if (key === shown) return;
            shown = key;
            track.textContent = '';
            list.forEach(function (c) { track.appendChild(item(c, false)); });
            move();
        }

        // Moving: the row is laid out twice and slides by half its width, so it never ends.
        function move() {
            var on = !paused && !still.matches && !wall.hidden;
            track.querySelectorAll('[aria-hidden="true"]').forEach(function (li) { li.remove(); });
            if (on) {
                var first = Array.prototype.slice.call(track.children);
                first.forEach(function (li) { var copy = li.cloneNode(true); copy.setAttribute('aria-hidden', 'true'); copy.querySelector('a').tabIndex = -1; track.appendChild(copy); });
                wall.style.setProperty('--wall-time', (first.length * 7) + 's');
            }
            wall.classList.toggle('is-moving', on);
            toggle.hidden = still.matches;
            toggle.textContent = paused ? toggle.dataset.play : toggle.dataset.pause;
            toggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
        }

        toggle.addEventListener('click', function () { paused = !paused; move(); });
        if (still.addEventListener) still.addEventListener('change', move);

        draw(@js($latest));

        setInterval(function () {
            if (document.hidden) return;
            fetch(wall.dataset.feed, { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) { if (data && Array.isArray(data.certificates)) draw(data.certificates); })
                .catch(function () {});
        }, 60000);
    })();
    </script>

    {{-- ================= HOW ================= --}}
    <section class="bg-white" aria-labelledby="cert-how-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <h2 id="cert-how-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9">{{ __('Caranya') }}</h2>
            <ol class="mt-8 grid md:grid-cols-3 gap-x-10 gap-y-8">
                @foreach([
                    [__('Pilih jalur dan tanggal'), __('Pilih jalur yang kamu daki dan isi tanggalnya.')],
                    [__('Unggah satu foto'), __('Unggah satu foto yang memperlihatkan dirimu di gunung itu, misalnya di puncak, di plang pos, atau di jalur.')],
                    [__('Tunggu ditinjau'), __('Admin meninjau fotonya. Kalau sesuai, sertifikat terbit dengan kode dan tautan yang bisa dicek siapa pun.')],
                ] as [$term, $desc])
                <li class="border-t-2 border-rs-z9/15 pt-4 min-w-0">
                    <p class="rs-display rs-num text-5xl text-rs-z7 leading-none" aria-hidden="true">{{ $loop->iteration }}</p>
                    <h3 class="mt-3 text-lg font-bold text-rs-ink">{{ $term }}</h3>
                    <p class="mt-1 text-rs-ink leading-relaxed">{{ $desc }}</p>
                </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ================= REVIEW ================= --}}
    <section aria-labelledby="cert-review-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 grid lg:grid-cols-12 gap-x-14 gap-y-8">
            <div class="lg:col-span-5 min-w-0">
                <h2 id="cert-review-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9 [text-wrap:balance]">{{ __('Yang ditinjau admin.') }}</h2>
                <p class="mt-4 text-rs-ink leading-relaxed">{{ __('Setiap pengajuan dibuka satu per satu oleh admin, jadi sertifikat tidak langsung terbit.') }}</p>
            </div>
            <dl class="lg:col-span-7 min-w-0 space-y-6">
                @foreach([
                    [__('Kamu terlihat di foto'), __('Foto harus memperlihatkan dirimu di gunung itu. Foto pemandangan saja tidak cukup.')],
                    [__('Lokasi dan waktu foto'), __('Kalau foto masih menyimpan lokasi dan waktu pengambilan, admin membandingkannya dengan jalur dan tanggal yang kamu isi. Foto asli dari kamera biasanya menyimpannya, foto yang dikirim lewat aplikasi obrolan biasanya tidak.')],
                    [__('Hasil tinjauan'), __('Kalau disetujui, sertifikat terbit. Kalau ditolak, kamu mendapat catatan alasannya dan bisa mengajukan lagi dengan foto lain.')],
                ] as [$term, $desc])
                <div class="border-l-4 border-rs-z7 pl-4">
                    <dt class="text-lg font-bold text-rs-ink">{{ $term }}</dt>
                    <dd class="mt-1 text-rs-ink leading-relaxed">{{ $desc }}</dd>
                </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ================= CHECK A CODE ================= --}}
    <section id="cek" class="rs-on-dark bg-rs-z9 text-white scroll-mt-20" aria-labelledby="cert-check-title">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <h2 id="cert-check-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95]">{{ __('Cek keaslian sertifikat.') }}</h2>
            <p class="mt-4 text-[#d1fae5] leading-relaxed">{{ __('Masukkan kode yang tertulis di sertifikat. Kalau sertifikat itu memang diterbitkan RuteStrip, halamannya terbuka.') }}</p>
            <form method="GET" action="{{ route('certificates.check') }}" class="mt-6">
                <label for="kode" class="block font-semibold">{{ __('Kode sertifikat') }}</label>
                <div class="mt-2 flex flex-col sm:flex-row gap-3">
                    <input type="text" name="kode" id="kode" value="{{ old('kode') }}" required maxlength="120" autocomplete="off" autocapitalize="characters" spellcheck="false"
                           class="rs-input rs-on-light rs-num sm:flex-1 uppercase" aria-describedby="kode-hint @error('kode') kode-error @enderror" @error('kode') aria-invalid="true" @enderror>
                    <button type="submit" class="rs-sign w-full sm:w-auto">{{ __('Cek kode') }}</button>
                </div>
                <p id="kode-hint" class="mt-2 text-sm text-[#d1fae5]">{{ __('Kode diawali RS- lalu 8 huruf dan angka. Tautan sertifikat juga bisa ditempel di sini.') }}</p>
                @error('kode')
                <p id="kode-error" role="alert" class="mt-3 flex items-start gap-2 rounded-lg bg-white px-3 py-2 font-semibold text-[#7f1d1d]"><x-icon name="exclamation" class="w-5 h-5 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                @enderror
            </form>
        </div>
    </section>

    {{-- ================= GOOD TO KNOW ================= --}}
    <section class="bg-white" aria-labelledby="cert-know-title">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <h2 id="cert-know-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9">{{ __('Yang perlu kamu tahu') }}</h2>
            <dl class="mt-8 grid sm:grid-cols-2 gap-x-12 gap-y-7 max-w-5xl">
                @foreach([
                    [__('Bukan dokumen resmi'), __('Sertifikat ini kenang-kenangan dari RuteStrip, bukan dokumen resmi pengelola gunung dan bukan pengganti tiket atau izin pendakian.')],
                    [__('Fotomu, pilihanmu'), __('Kamu memilih apakah foto tampil di halaman sertifikat. Kalau tidak, foto hanya dilihat admin.')],
                    [__('Bisa dihapus kapan saja'), __('Sertifikat beserta fotonya bisa kamu hapus sendiri dari halaman pengajuan.')],
                    [__('Bisa diunduh dan dicetak'), __('Sertifikat yang sudah terbit bisa diunduh sebagai gambar atau PDF, dan dicetak di kertas ukuran apa pun.')],
                    [__('Tanpa biaya'), __('Mengajukan dan membuka sertifikat tidak dipungut biaya.')],
                    [__('Maksimal :count pengajuan menunggu', ['count' => \App\Models\Certificate::MAX_PENDING]), __('Kalau sudah ada :count pengajuan yang belum ditinjau, tunggu hasilnya sebelum mengirim lagi.', ['count' => \App\Models\Certificate::MAX_PENDING])],
                ] as [$term, $desc])
                <div class="min-w-0">
                    <dt class="font-bold text-rs-ink">{{ $term }}</dt>
                    <dd class="mt-1 text-rs-ink leading-relaxed">{{ $desc }}</dd>
                </div>
                @endforeach
            </dl>

            <div class="mt-12 border-t-2 border-rs-z9/15 pt-8 flex flex-col sm:flex-row sm:items-center gap-x-6 gap-y-3">
                <a href="{{ route('certificates.create') }}" class="rs-btn w-full sm:w-auto">{{ __('Ajukan sertifikat') }}</a>
                <a href="{{ route('routes.index') }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Belum mendaki? Lihat semua jalur') }}</a>
                <a href="{{ route('privacy.policy') }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Kebijakan privasi') }}</a>
            </div>
        </div>
    </section>
</div>
@endsection
