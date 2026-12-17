{{--
    Community invite card: slides in once, can be closed, and then stays away.
    Included from layouts/app, so it covers rutestrip.ai.id, rutestrip.com and
    certificate.rutestrip.ai.id (all three share that layout).
    Dismissal is remembered in localStorage: 7 days after closing, 30 days after
    tapping any invite link. Hidden on the /gabung page itself, on auth pages
    and in the admin panel.
--}}
@unless(request()->routeIs('gabung', 'login', 'register', 'admin.login', 'admin.*', 'account.delete'))
<style>
    #rs-community {
        position: fixed; z-index: 60;
        left: calc(12px + env(safe-area-inset-left, 0px));
        right: calc(12px + env(safe-area-inset-right, 0px));
        bottom: calc(4rem + env(safe-area-inset-bottom, 0px) + 12px + var(--rs-fab-lift, 0px));
        opacity: 0; transform: translateY(24px) scale(.98); pointer-events: none;
        transition: opacity .38s cubic-bezier(.22, 1.36, .36, 1), transform .38s cubic-bezier(.22, 1.36, .36, 1);
    }
    #rs-community.rs-community-in { opacity: 1; transform: translateY(0) scale(1); pointer-events: auto; }
    #rs-community.rs-community-out { opacity: 0; transform: translateY(16px) scale(.98); pointer-events: none; transition-duration: .24s; }
    @media (min-width: 768px) {
        #rs-community {
            left: auto; right: calc(24px + env(safe-area-inset-right, 0px));
            bottom: calc(96px + var(--rs-fab-lift, 0px));
            width: 384px; max-width: calc(100vw - 48px);
        }
    }
    .rs-community-btn { transition: transform .15s ease, filter .15s ease, background-color .15s ease; }
    .rs-community-btn:hover { transform: translateY(-1px); filter: brightness(1.05); }
    .rs-community-btn:active { transform: translateY(0); }
    @media (prefers-reduced-motion: reduce) {
        #rs-community, .rs-community-btn { transition: none; }
        #rs-community { transform: none; }
    }
    @media print { #rs-community { display: none !important; } }
</style>

<section id="rs-community" hidden role="dialog" aria-modal="false"
         aria-labelledby="rs-community-title" aria-describedby="rs-community-desc"
         class="rounded-2xl border-2 border-rs-z9 bg-white shadow-[0_24px_60px_-16px_rgb(5_59_48/0.5)] overflow-hidden">
    <div class="relative bg-rs-z9 text-white px-5 pt-5 pb-4 overflow-hidden">
        @include('partials.rs-contours', ['seed' => 17, 'tone' => 'dark', 'class' => 'absolute inset-0 w-full h-full pointer-events-none', 'peaks' => [[760, 90, 9]]])
        <div class="relative flex items-start gap-3.5 pr-9">
            <img src="/images/icons/icon-192.png" alt="" width="52" height="52" class="w-[52px] h-[52px] rounded-xl border border-white/25 shrink-0">
            <div class="min-w-0">
                <p class="inline-flex rounded bg-rs-sun px-2 py-0.5 text-xs font-bold text-rs-z9">{{ __('Komunitas RuteStrip') }}</p>
                <h2 id="rs-community-title" class="rs-display mt-2 uppercase text-[1.7rem] leading-[0.95]">{{ __('Naik gunung lebih seru bareng komunitas') }}</h2>
            </div>
        </div>
        <button type="button" data-community-close
                class="absolute top-3 right-3 w-11 h-11 rounded-full grid place-items-center text-white/85 hover:text-white hover:bg-white/15 transition-colors"
                aria-label="{{ __('Tutup ajakan gabung komunitas') }}">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>

    <div class="px-5 py-4">
        <p id="rs-community-desc" class="text-sm leading-relaxed text-rs-ink">
            {{ __('Gabung grup pendaki RuteStrip buat tanya kondisi jalur dan cari teman naik. Ikuti juga media sosial kami untuk info gunung dan tips pendakian tiap hari.') }}
        </p>

        <div class="mt-4 grid grid-cols-2 gap-2.5">
            <a href="https://chat.whatsapp.com/BWM3XynsbLXGyVA0uN5F4m?s=cl&p=i&iam=2" target="_blank" rel="noopener" data-community-link
               class="rs-community-btn inline-flex items-center justify-center gap-2 min-h-[48px] rounded-lg px-3 text-sm font-bold text-[#053b30]"
               style="background:#25d366">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.4A8.5 8.5 0 1 1 21 11.5z"/><path d="M9 9.5c.5 2.5 3 5 5.5 5.5l1-1.5 2.5 1c-.3 1.5-1.5 2.5-3 2.5-4.5 0-9-4.5-9-9 0-1.5 1-2.7 2.5-3l1 2.5L9 9.5z" fill="currentColor" stroke="none"/></svg>
                <span>{{ __('Grup WhatsApp') }}</span>
            </a>
            <a href="https://www.instagram.com/rutestrip.ai.id/" target="_blank" rel="noopener" data-community-link
               class="rs-community-btn inline-flex items-center justify-center gap-2 min-h-[48px] rounded-lg px-3 text-sm font-bold text-white"
               style="background:linear-gradient(135deg,#f9ce34,#ee2a7b 55%,#6228d7)">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r="1.15" fill="currentColor" stroke="none"/></svg>
                <span>Instagram</span>
            </a>
        </div>

        <div class="mt-2.5 grid grid-cols-4 gap-2.5">
            @foreach([
                ['Threads', 'https://www.threads.com/@rutestrip.ai.id', '<circle cx="12" cy="12" r="3.6"/><path d="M15.6 12v1.6a2.4 2.4 0 0 0 4.8 0V12a8.4 8.4 0 1 0-3.2 6.5"/>'],
                ['TikTok', 'https://www.tiktok.com/@rutestrip.ai.id', '<path d="M9 12.5a3.5 3.5 0 1 0 3.5 3.5V4.5c.6 2.6 2.6 4.6 5.5 5"/>'],
                ['Telegram', 'https://t.me/rutestrip_group', '<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7z"/>'],
            ] as [$label, $href, $icon])
            <a href="{{ $href }}" target="_blank" rel="noopener" data-community-link
               class="rs-community-btn flex flex-col items-center justify-center gap-1 min-h-[56px] rounded-lg border border-rs-line bg-white px-1 py-2 text-xs font-semibold text-rs-z9 hover:bg-[#ecfdf5]"
               aria-label="{{ $label }} RuteStrip">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                <span>{{ $label }}</span>
            </a>
            @endforeach
            <a href="https://rutestrip.ai.id/gabung" data-community-link
               class="rs-community-btn flex flex-col items-center justify-center gap-1 min-h-[56px] rounded-lg border-2 border-rs-z9 bg-rs-sun px-1 py-2 text-xs font-bold text-rs-z9"
               aria-label="{{ __('Lihat semua tautan komunitas RuteStrip') }}">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                <span>{{ __('Semua link') }}</span>
            </a>
        </div>

        <button type="button" data-community-close
                class="mt-3 w-full min-h-[44px] rounded-lg text-sm font-semibold text-rs-muted hover:text-rs-z9 hover:bg-rs-paper transition-colors">
            {{ __('Nanti saja') }}
        </button>
    </div>
</section>

<script>
    (function () {
        var card = document.getElementById('rs-community');
        if (!card) return;
        var KEY = 'rs_community_popup_v1';
        var DAY = 24 * 60 * 60 * 1000;

        function snoozedUntil() {
            try { return parseInt(localStorage.getItem(KEY) || '0', 10) || 0; } catch (e) { return 0; }
        }
        function snooze(days) {
            try { localStorage.setItem(KEY, String(Date.now() + days * DAY)); } catch (e) {}
            try { sessionStorage.setItem(KEY, '1'); } catch (e) {}
        }
        function seenThisSession() {
            try { return sessionStorage.getItem(KEY) === '1'; } catch (e) { return false; }
        }
        function close(days) {
            snooze(days);
            card.classList.remove('rs-community-in');
            card.classList.add('rs-community-out');
            setTimeout(function () { card.hidden = true; }, 260);
        }

        card.querySelectorAll('[data-community-close]').forEach(function (btn) {
            btn.addEventListener('click', function () { close(7); });
        });
        card.querySelectorAll('[data-community-link]').forEach(function (link) {
            link.addEventListener('click', function () { snooze(30); });
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !card.hidden) close(7);
        });

        if (seenThisSession() || snoozedUntil() > Date.now()) return;

        // Slide in after the page settles, and only once per session.
        setTimeout(function () {
            if (document.visibilityState !== 'visible') return;
            try { sessionStorage.setItem(KEY, '1'); } catch (e) {}
            card.hidden = false;
            requestAnimationFrame(function () {
                requestAnimationFrame(function () { card.classList.add('rs-community-in'); });
            });
        }, 2500);
    })();
</script>
@endunless
