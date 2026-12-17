{{--
    Community invite popup, styled after the Peka community popup: a centred
    panel over a dimmed backdrop, hard border and offset shadow, one tile,
    eyebrow, title, one sentence, full-width invite buttons, small note.
    Included from layouts/app, so it covers rutestrip.ai.id, rutestrip.com and
    certificate.rutestrip.ai.id (all three share that layout).
    Dismissal is remembered in localStorage: 7 days after closing, 30 days after
    tapping any invite link. Hidden on the /gabung page itself, on auth pages
    and in the admin panel.
--}}
@unless(request()->routeIs('gabung', 'login', 'register', 'admin.login', 'admin.*', 'account.delete'))
<style>
    #rs-community {
        position: fixed; inset: 0; z-index: 80;
        display: flex; align-items: center; justify-content: center;
        padding: 18px; background: rgb(4 32 26 / .58);
        opacity: 0; visibility: hidden;
        transition: opacity .25s ease, visibility 0s linear .25s;
    }
    #rs-community.rs-community-in { opacity: 1; visibility: visible; transition: opacity .25s ease; }
    .rs-community-panel {
        position: relative; width: min(100%, 420px);
        background: #fff; color: #14231d;
        border: 2.5px solid #053b30; border-radius: 16px;
        box-shadow: 8px 8px 0 #053b30;
        padding: 28px 26px 24px; text-align: center;
        transform: translateY(12px) scale(.98);
        transition: transform .25s ease;
    }
    #rs-community.rs-community-in .rs-community-panel { transform: translateY(0) scale(1); }
    .rs-community-close {
        position: absolute; top: 12px; right: 12px;
        width: 38px; height: 38px; display: grid; place-items: center;
        background: #fff; border: 2.5px solid #053b30; border-radius: 12px;
        color: #053b30; cursor: pointer;
    }
    .rs-community-close:active { transform: translate(2px, 2px); }
    .rs-community-tile {
        width: 60px; height: 60px; margin: 0 auto 16px;
        background: #ecfdf5; border: 2.5px solid #053b30; border-radius: 15px;
        display: flex; align-items: center; justify-content: center;
    }
    .rs-community-tile img {
        width: 42px; height: 42px; flex: none;
        aspect-ratio: 1 / 1; object-fit: contain; display: block;
    }
    .rs-community-eyebrow { font-size: 11.5px; font-weight: 800; letter-spacing: .22em; color: #047857; margin: 0 0 8px; }
    .rs-community-title { font-size: 24px; font-weight: 800; letter-spacing: -.02em; line-height: 1.2; color: #053b30; margin: 0 0 10px; }
    .rs-community-body { font-size: 15px; font-weight: 500; line-height: 1.55; color: #4b5d55; margin: 0 0 20px; }
    .rs-community-btn {
        display: flex; align-items: center; justify-content: center; gap: 10px;
        border-radius: 14px; padding: 14px 16px; margin-bottom: 12px;
        font-size: 16px; font-weight: 800; text-decoration: none;
        transition: transform .12s ease, filter .12s ease;
    }
    .rs-community-btn:hover { filter: brightness(1.05); }
    .rs-community-btn:active { transform: translate(2px, 2px); }
    .rs-community-btn.wa { background: #25d366; color: #053b30; }
    .rs-community-btn.ig { background: linear-gradient(135deg, #f9ce34, #ee2a7b 55%, #6228d7); color: #fff; }
    .rs-community-all {
        display: inline-flex; align-items: center; gap: 6px; min-height: 44px;
        font-size: 14px; font-weight: 700; color: #047857;
        text-decoration: underline; text-underline-offset: 4px;
    }
    .rs-community-note { font-size: 12.5px; font-weight: 600; color: #4b5d55; opacity: .75; margin: 6px 0 0; }
    @media (prefers-reduced-motion: reduce) {
        #rs-community, .rs-community-panel, .rs-community-btn { transition: none; }
        .rs-community-panel { transform: none; }
    }
    @media print { #rs-community { display: none !important; } }
</style>

<div id="rs-community" hidden role="dialog" aria-modal="true"
     aria-labelledby="rs-community-title" aria-describedby="rs-community-desc">
    <div class="rs-community-panel">
        <button type="button" data-community-close class="rs-community-close"
                aria-label="{{ __('Tutup ajakan gabung komunitas') }}">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>

        <span class="rs-community-tile" aria-hidden="true">
            <img src="/images/logo.svg" alt="" width="42" height="42">
        </span>
        <p class="rs-community-eyebrow">{{ __('KOMUNITAS RUTESTRIP') }}</p>
        <h2 id="rs-community-title" class="rs-community-title">{{ __('Gabung Komunitas RuteStrip') }}</h2>
        <p id="rs-community-desc" class="rs-community-body">
            {{ __('Tanya kondisi jalur, cari teman naik, dan dapat info gunung tiap hari. Info naik duluan di grup, sebelum naik ke feed.') }}
        </p>

        <a href="https://chat.whatsapp.com/BWM3XynsbLXGyVA0uN5F4m?s=cl&p=i&iam=2" target="_blank" rel="noopener" data-community-link class="rs-community-btn wa">
            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.4A8.5 8.5 0 1 1 21 11.5z"/><path d="M9 9.5c.5 2.5 3 5 5.5 5.5l1-1.5 2.5 1c-.3 1.5-1.5 2.5-3 2.5-4.5 0-9-4.5-9-9 0-1.5 1-2.7 2.5-3l1 2.5L9 9.5z" fill="currentColor" stroke="none"/></svg>
            <span>{{ __('Gabung Grup WhatsApp') }}</span>
        </a>
        <a href="https://www.instagram.com/rutestrip.ai.id/" target="_blank" rel="noopener" data-community-link class="rs-community-btn ig">
            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r="1.15" fill="currentColor" stroke="none"/></svg>
            <span>{{ __('Ikuti Instagram') }}</span>
        </a>

        <a href="https://rutestrip.ai.id/gabung" data-community-link class="rs-community-all">
            <span>{{ __('Lihat semua link komunitas') }}</span>
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
        <p class="rs-community-note">{{ __('Gratis, tanpa daftar.') }}</p>
    </div>
</div>

<script>
    (function () {
        var overlay = document.getElementById('rs-community');
        if (!overlay) return;
        var KEY = 'rs_community_popup_v3';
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
            overlay.classList.remove('rs-community-in');
            setTimeout(function () { overlay.hidden = true; }, 260);
        }

        overlay.querySelectorAll('[data-community-close]').forEach(function (btn) {
            btn.addEventListener('click', function () { close(7); });
        });
        overlay.querySelectorAll('[data-community-link]').forEach(function (link) {
            link.addEventListener('click', function () { snooze(30); });
        });
        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) close(7);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !overlay.hidden) close(7);
        });

        if (seenThisSession() || snoozedUntil() > Date.now()) return;

        // Appear after the page settles, once per session, like the Peka popup.
        setTimeout(function () {
            if (document.visibilityState !== 'visible') return;
            try { sessionStorage.setItem(KEY, '1'); } catch (e) {}
            overlay.hidden = false;
            requestAnimationFrame(function () {
                requestAnimationFrame(function () { overlay.classList.add('rs-community-in'); });
            });
        }, 3500);
    })();
</script>
@endunless
