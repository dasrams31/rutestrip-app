{{-- ================= NEWEST CERTIFICATES =================
     A slow-moving row of framed certificates: the newest issued ones whose hiker chose to
     show the photo. Included by the certificate landing page and by the home page under its certificate section.
     Built by the script below from the same list /terbaru returns, asked
     again every minute, so a certificate issued while the page is open appears by itself.
     Hidden until there are WALL_MIN of them. The row stops for people who asked for less
     motion, on hover, on keyboard focus, and with the button. --}}
@php($latest = \App\Http\Controllers\CertificateController::latestIssued())
<section class="rs-wall bg-[#f3f1e7]" aria-labelledby="cert-wall-title" data-cert-wall data-feed="{{ route('certificates.latest') }}" data-min="{{ \App\Http\Controllers\CertificateController::WALL_MIN }}" @if(count($latest) < \App\Http\Controllers\CertificateController::WALL_MIN) hidden @endif>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 sm:pt-20">
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
            <div class="min-w-0">
                <h2 id="cert-wall-title" class="rs-display uppercase text-[clamp(2rem,6vw,3.25rem)] leading-[0.95] text-rs-z9">{{ __('Bagikan kenanganmu di RuteStrip') }}</h2>
                <p class="mt-3 max-w-2xl text-rs-ink leading-relaxed">{{ __('Ini sertifikat yang baru terbit, dari pendaki yang memilih menampilkan fotonya. Ketuk bingkainya untuk membuka sertifikat aslinya.') }} <a href="{{ route('certificates.create') }}" class="font-semibold text-rs-z9 underline underline-offset-4">{{ __('Ajukan sertifikatmu') }}</a></p>
            </div>
            <button type="button" class="rs-wall-toggle shrink-0" data-wall-toggle aria-pressed="false" data-pause="{{ __('Hentikan gerakan') }}" data-play="{{ __('Jalankan lagi') }}">{{ __('Hentikan gerakan') }}</button>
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
    /* Own button style: the home page does not load partials.rs-kit. */
    .rs-wall-toggle { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 1rem; border-radius: 8px; border: 2px solid #053b30; background: #fff; color: #053b30; font-weight: 700; font-size: .875rem; line-height: 1.2; }
    .rs-wall-toggle:hover { background: #ecfdf5; }
    .rs-wall-toggle:focus-visible { outline: 3px solid #053b30; outline-offset: 3px; }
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
