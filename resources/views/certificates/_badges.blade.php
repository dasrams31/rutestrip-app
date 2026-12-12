{{-- Hiking badges (BadgeService). $badges: the list; $locked: also show the ones not earned yet, with progress. --}}
@php
    $shown = array_values(array_filter($badges, fn ($b) => $b['earned'] || ($locked ?? false)));
@endphp
@once
<style>
    .rs-badge-mark { width: 3rem; height: 3rem; flex: none; display: flex; align-items: center; justify-content: center; border-radius: 9999px; }
    .rs-badge-earned .rs-badge-mark { background: #053b30; color: #fde68a; box-shadow: inset 0 0 0 2px #fde68a, 0 0 0 2px #053b30; }
    .rs-badge-locked .rs-badge-mark { background: transparent; color: #4b5d55; border: 2px dashed #7c8a83; }
</style>
@endonce
<ul class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    @foreach($shown as $b)
    <li class="rs-card p-3 sm:p-4 flex items-center gap-3 min-w-0 {{ $b['earned'] ? 'rs-badge-earned' : 'rs-badge-locked' }}">
        <span class="rs-badge-mark" aria-hidden="true"><x-icon :name="$b['icon']" class="w-6 h-6" /></span>
        <span class="min-w-0">
            <span class="block font-bold text-rs-ink leading-tight">{{ $b['name'] }}@unless($b['earned'])<span class="font-normal text-rs-muted"> · {{ __('belum') }}</span>@endunless</span>
            <span class="block text-sm text-rs-muted leading-snug">{{ $b['earned'] || ! $b['progress'] ? $b['how'] : $b['how'] . ' ' . $b['progress'] . '.' }}</span>
        </span>
    </li>
    @endforeach
</ul>
