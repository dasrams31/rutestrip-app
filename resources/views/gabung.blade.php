@extends('layouts.app')

{{-- Community microsite: one shareable page for every RuteStrip social account
     and community group. Lives at /gabung on the main site. --}}
@section('title', 'Gabung Komunitas RuteStrip')
@section('meta_description', 'Gabung komunitas RuteStrip: grup WhatsApp dan Telegram pendaki, plus Instagram, Threads, dan TikTok @rutestrip.ai.id untuk info jalur, cuaca, dan tips pendakian.')
@section('canonical', 'https://rutestrip.ai.id/gabung')

@section('content')
@include('partials.rs-kit')
@php
    $groups = [
        [
            'name' => 'Grup WhatsApp',
            'handle' => 'Komunitas pendaki RuteStrip',
            'desc' => 'Ngobrol santai, tanya kondisi jalur, cari teman naik, dan info terbaru langsung dari sesama pendaki.',
            'href' => 'https://chat.whatsapp.com/BWM3XynsbLXGyVA0uN5F4m?s=cl&p=i&iam=2',
            'cta' => 'Gabung grup WhatsApp',
            'tile' => 'background:#25d366;color:#053b30',
            'primary' => true,
            'icon' => '<path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.4A8.5 8.5 0 1 1 21 11.5z"/><path d="M9 9.5c.5 2.5 3 5 5.5 5.5l1-1.5 2.5 1c-.3 1.5-1.5 2.5-3 2.5-4.5 0-9-4.5-9-9 0-1.5 1-2.7 2.5-3l1 2.5L9 9.5z" fill="currentColor" stroke="none"/>',
        ],
        [
            'name' => 'Grup Telegram',
            'handle' => '@rutestrip_group',
            'desc' => 'Ruang diskusi pendaki di Telegram. Tanya jalur, berbagi laporan kondisi, dan atur rencana naik bareng.',
            'href' => 'https://t.me/rutestrip_group',
            'cta' => 'Gabung grup Telegram',
            'tile' => 'background:#229ed9;color:#fff',
            'primary' => false,
            'icon' => '<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7z"/>',
        ],
    ];
    $socials = [
        [
            'name' => 'Instagram',
            'handle' => '@rutestrip.ai.id',
            'desc' => 'Foto jalur, info gunung, dan cuplikan pendakian.',
            'href' => 'https://www.instagram.com/rutestrip.ai.id/',
            'tile' => 'background:linear-gradient(135deg,#f9ce34,#ee2a7b 55%,#6228d7);color:#fff',
            'icon' => '<rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r="1.15" fill="currentColor" stroke="none"/>',
        ],
        [
            'name' => 'Threads',
            'handle' => '@rutestrip.ai.id',
            'desc' => 'Update singkat info jalur, cuaca, dan tips pendakian.',
            'href' => 'https://www.threads.com/@rutestrip.ai.id',
            'tile' => 'background:#111;color:#fff',
            'icon' => '<circle cx="12" cy="12" r="3.6"/><path d="M15.6 12v1.6a2.4 2.4 0 0 0 4.8 0V12a8.4 8.4 0 1 0-3.2 6.5"/>',
        ],
        [
            'name' => 'TikTok',
            'handle' => '@rutestrip.ai.id',
            'desc' => 'Video tips pendakian dan sorotan jalur gunung.',
            'href' => 'https://www.tiktok.com/@rutestrip.ai.id',
            'tile' => 'background:#111;color:#fff',
            'icon' => '<path d="M9 12.5a3.5 3.5 0 1 0 3.5 3.5V4.5c.6 2.6 2.6 4.6 5.5 5"/>',
        ],
    ];
@endphp
<style>
    .rs-join-card { transition: transform .16s ease, border-color .16s ease, box-shadow .16s ease; }
    .rs-join-card:hover { transform: translateY(-2px); border-color: #047857; box-shadow: 0 14px 30px -18px rgb(5 59 48 / .45); }
    .rs-join-card:active { transform: translateY(0); }
    .rs-join-arrow { transition: transform .16s ease; }
    .rs-join-card:hover .rs-join-arrow { transform: translateX(3px); }
    @media (prefers-reduced-motion: reduce) {
        .rs-join-card, .rs-join-arrow { transition: none; }
        .rs-join-card:hover { transform: none; }
    }
</style>
<div class="rs-app">
    <section class="rs-on-dark relative overflow-hidden bg-rs-z9 text-white -mt-4" aria-labelledby="gabung-title">
        @include('partials.rs-contours', ['seed' => 31, 'tone' => 'dark', 'class' => 'absolute inset-0 w-full h-full pointer-events-none', 'peaks' => [[880, 170, 13], [240, 420, 8]]])
        <div class="relative max-w-2xl mx-auto px-4 sm:px-6 pt-12 pb-12 sm:pt-16 sm:pb-16 text-center">
            <img src="{{ asset('images/icons/icon-512.png') }}" alt="Logo RuteStrip" width="96" height="96"
                 class="mx-auto w-24 h-24 rounded-[1.6rem] border-2 border-white/25 shadow-2xl">
            <p class="mt-6 inline-flex items-center gap-2 rounded bg-rs-sun px-2.5 py-1 text-sm font-bold text-rs-z9">rutestrip.ai.id/gabung</p>
            <h1 id="gabung-title" class="rs-display mt-4 uppercase text-[clamp(2.7rem,11vw,4.8rem)] leading-[0.9] [text-wrap:balance]">Naik gunung lebih seru bareng komunitas.</h1>
            <p class="mt-5 max-w-xl mx-auto text-base sm:text-lg leading-relaxed text-[#d1fae5]">Gabung grup pendaki RuteStrip, lalu ikuti kami di media sosial untuk info jalur, cuaca gunung, dan tips pendakian tiap hari.</p>
            <button type="button" id="rs-copy-gabung"
                    class="rs-btn-ghost mt-7 min-h-[48px] px-5 text-sm sm:text-base"
                    data-url="https://rutestrip.ai.id/gabung">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                <span id="rs-copy-gabung-label">Salin tautan halaman ini</span>
            </button>
        </div>
    </section>

    <section class="max-w-2xl mx-auto px-4 sm:px-6 py-10 sm:py-14" aria-labelledby="grup-title">
        <p class="rs-display uppercase text-2xl leading-none text-rs-z7">01 · Komunitas</p>
        <h2 id="grup-title" class="rs-display mt-2 uppercase text-4xl sm:text-5xl leading-none text-rs-z9">Gabung grupnya</h2>

        <div class="mt-6 space-y-4">
            @foreach($groups as $group)
            <a href="{{ $group['href'] }}" target="_blank" rel="noopener"
               class="rs-join-card rs-card flex items-center gap-4 p-5 sm:p-6 {{ $group['primary'] ? 'border-2 !border-rs-z7' : '' }}"
               aria-label="{{ $group['cta'] }}">
                <span class="shrink-0 w-14 h-14 sm:w-16 sm:h-16 rounded-2xl grid place-items-center" style="{{ $group['tile'] }}" aria-hidden="true">
                    <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $group['icon'] !!}</svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="rs-display uppercase text-3xl leading-none text-rs-z9">{{ $group['name'] }}</span>
                        @if($group['primary'])
                        <span class="rounded bg-rs-sun px-2 py-0.5 text-xs font-bold text-rs-z9">Paling ramai</span>
                        @endif
                    </span>
                    <span class="mt-1 block text-sm font-semibold text-rs-z7 [overflow-wrap:anywhere]">{{ $group['handle'] }}</span>
                    <span class="mt-1.5 block text-sm sm:text-base leading-relaxed text-rs-ink">{{ $group['desc'] }}</span>
                </span>
                <svg class="rs-join-arrow w-6 h-6 shrink-0 text-rs-z7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
            @endforeach
        </div>

        <p class="rs-display mt-12 uppercase text-2xl leading-none text-rs-z7">02 · Media sosial</p>
        <h2 class="rs-display mt-2 uppercase text-4xl sm:text-5xl leading-none text-rs-z9">Ikuti RuteStrip</h2>

        <div class="mt-6 space-y-4">
            @foreach($socials as $social)
            <a href="{{ $social['href'] }}" target="_blank" rel="noopener"
               class="rs-join-card rs-card flex items-center gap-4 p-5 sm:p-6"
               aria-label="Buka {{ $social['name'] }} RuteStrip {{ $social['handle'] }}">
                <span class="shrink-0 w-14 h-14 sm:w-16 sm:h-16 rounded-2xl grid place-items-center" style="{{ $social['tile'] }}" aria-hidden="true">
                    <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $social['icon'] !!}</svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="rs-display block uppercase text-3xl leading-none text-rs-z9">{{ $social['name'] }}</span>
                    <span class="mt-1 block text-sm font-semibold text-rs-z7 [overflow-wrap:anywhere]">{{ $social['handle'] }}</span>
                    <span class="mt-1.5 block text-sm sm:text-base leading-relaxed text-rs-ink">{{ $social['desc'] }}</span>
                </span>
                <svg class="rs-join-arrow w-6 h-6 shrink-0 text-rs-z7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
            @endforeach
        </div>

        <div class="mt-12 rounded-xl bg-rs-z9 text-white p-6 sm:p-8 text-center relative overflow-hidden">
            @include('partials.rs-contours', ['seed' => 9, 'tone' => 'dark', 'class' => 'absolute inset-0 w-full h-full pointer-events-none'])
            <div class="relative">
                <h2 class="rs-display uppercase text-3xl sm:text-4xl leading-none">Sudah siap naik?</h2>
                <p class="mt-3 text-[#d1fae5] leading-relaxed">Cari jalur pendakian gunung di Jawa, bandingkan jarak dan tanjakannya, lalu rencanakan pendakianmu.</p>
                <div class="mt-6 flex flex-col sm:flex-row justify-center gap-3">
                    <a href="https://rutestrip.ai.id/" class="rs-sign w-full sm:w-auto">Cari jalur pendakian</a>
                    <a href="https://rutestrip.com/blog" class="rs-btn-ghost w-full sm:w-auto">Baca blog pendakian</a>
                </div>
            </div>
        </div>

        <p class="mt-8 text-center text-sm text-rs-muted">Sampai ketemu di jalur. Tetap cek info resmi pengelola gunung sebelum berangkat, ya.</p>
    </section>
</div>

@push('scripts')
<script>
    (function () {
        var button = document.getElementById('rs-copy-gabung');
        var label = document.getElementById('rs-copy-gabung-label');
        if (!button || !label) return;
        button.addEventListener('click', function () {
            var url = button.getAttribute('data-url');
            var done = function () {
                label.textContent = 'Tautan tersalin';
                setTimeout(function () { label.textContent = 'Salin tautan halaman ini'; }, 2400);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done).catch(function () { window.prompt('Salin tautan ini:', url); });
            } else {
                window.prompt('Salin tautan ini:', url);
            }
        });
    })();
</script>
@endpush
@endsection
