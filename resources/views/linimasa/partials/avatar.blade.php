{{--
    Avatar: the hiker's profile photo when they uploaded one, otherwise their initial on
    the same zamrud square as the navbar account button.
    Params: name, photo? (URL, User::avatarUrl()), size ('sm' 36 px | 'md' 44 px | 'lg' 64 px | 'xl' 96 px),
    ring (bool: has an active story).
--}}
@php
    $initial = mb_strtoupper(mb_substr(trim((string) ($name ?? '')) ?: '?', 0, 1));
    $sizeClass = ['sm' => 'w-9 h-9 text-sm', 'md' => 'w-11 h-11 text-base', 'lg' => 'w-16 h-16 text-2xl', 'xl' => 'w-24 h-24 text-4xl'][$size ?? 'md'];
    $px = ['sm' => 36, 'md' => 44, 'lg' => 64, 'xl' => 96][$size ?? 'md'];
    $ringClass = !empty($ring) ? 'ring-[3px] ring-[#047857] ring-offset-2 ring-offset-white' : '';
@endphp
@if(!empty($photo))
<img src="{{ $photo }}" alt="" width="{{ $px }}" height="{{ $px }}" loading="lazy" decoding="async" class="{{ $sizeClass }} shrink-0 rounded-lg object-cover bg-[#e7efe9] {{ $ringClass }}">
@else
<span class="{{ $sizeClass }} shrink-0 rounded-lg bg-[#047857] text-white font-bold inline-flex items-center justify-center {{ $ringClass }}" aria-hidden="true">{{ $initial }}</span>
@endif
