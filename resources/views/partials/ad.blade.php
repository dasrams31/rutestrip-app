{{-- One Google AdSense unit ("rutestrip-ad1", responsive). The loader script is in the head of
     layouts.app. Use at most once per page. The block takes no room and shows no label until Google
     reports the slot as filled, so an ad blocker or an empty slot leaves no gap. The wrapper must stay
     displayed: AdSense measures its width to choose the ad size. --}}
<div class="rs-ad {{ $class ?? '' }}" role="complementary" aria-label="{{ __('Iklan') }}">
    <p class="rs-ad-label">{{ __('Iklan') }}</p>
    <ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-2702137919168055" data-ad-slot="5952549576" data-ad-format="auto" data-full-width-responsive="true"></ins>
    <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
</div>
@once
<style>
    .rs-ad { max-width: 100%; overflow: hidden; }
    .rs-ad-label { display: none; margin: 0 0 .375rem; font-size: .75rem; line-height: 1rem; color: #4b5d55; }
    .rs-ad:has(ins[data-ad-status="filled"]) { margin-top: 2rem; margin-bottom: 2rem; }
    .rs-ad:has(ins[data-ad-status="filled"]) .rs-ad-label { display: block; }
    .rs-ad ins[data-ad-status="unfilled"] { display: none !important; }
    @media print { .rs-ad { display: none; } }
</style>
@endonce
