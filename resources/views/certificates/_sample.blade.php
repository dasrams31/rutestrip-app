{{-- Sample certificate for the landing pages. Every value is a visible placeholder, never a made-up hiker. --}}
@once
<style>
    .rs-cert-sample { background: #fbfaf5; border: 8px solid #053b30; outline: 1px solid #053b30; outline-offset: -14px; color: #14261f; }
    .rs-on-dark .rs-cert-sample { border-color: #fbfaf5; outline-color: #053b30; }
</style>
@endonce
<figure class="min-w-0">
    <div class="rs-cert-sample rs-on-light relative p-6 sm:p-8 rounded-sm shadow-xl {{ $tilt ?? '' }}">
        <p class="absolute right-5 top-5 sm:right-7 sm:top-7 rounded bg-[#fde68a] px-2 py-0.5 text-sm font-bold text-[#053b30]">{{ __('Contoh') }}</p>
        <p class="flex items-center gap-2.5">
            <img src="{{ asset('images/icons/icon-192.png') }}" alt="" width="36" height="36" loading="lazy" class="w-9 h-9 rounded-lg">
            <span class="rs-display text-2xl text-[#053b30] leading-none">RuteStrip</span>
        </p>
        <p class="mt-6 rs-display uppercase tracking-wide text-lg text-[#047857] leading-none">{{ __('Sertifikat pendakian') }}</p>
        <p class="mt-4 text-sm text-[#4b5d55]">{{ __('Diberikan kepada') }}</p>
        <p class="rs-display uppercase text-[clamp(1.75rem,6vw,2.75rem)] leading-[0.95] text-[#053b30]">{{ __('Nama kamu') }}</p>
        <p class="mt-3 text-sm text-[#4b5d55]">{{ __('yang telah mendaki') }}</p>
        <p class="rs-display uppercase text-[clamp(1.25rem,4vw,1.75rem)] leading-none text-[#14261f]">{{ __('Jalur yang kamu daki') }}</p>
        <div class="mt-5 flex items-end justify-between gap-4 border-t border-[#dcd8c9] pt-3">
            <p class="text-sm text-[#4b5d55] leading-snug">{{ __('Kode sertifikat') }}<br><span class="rs-num font-bold text-[#053b30]">RS-XXXXXXXX</span></p>
            <p class="flex items-center gap-2 rounded border border-dashed border-[#7c8a83] px-3 py-2 text-sm text-[#4b5d55]"><x-icon name="photograph" class="w-5 h-5 shrink-0" />{{ __('Fotomu di gunung') }}</p>
        </div>
    </div>
    <figcaption class="mt-4 text-sm {{ $captionClass ?? 'text-rs-muted' }}">{{ __('Contoh tampilan. Isinya diganti nama, jalur, tanggal, dan fotomu.') }}</figcaption>
</figure>
