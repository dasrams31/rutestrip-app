@extends('layouts.app')

@section('title', __('Profil :name', ['name' => $user->name]))
@section('meta_description', filled($user->bio) ? $user->bio : __(':name di Linimasa RuteStrip.', ['name' => $user->name]))
@section('robots', 'noindex, nofollow')

@section('content')
@include('partials.rs-kit')
@include('linimasa.partials.scripts')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'back' => auth()->check() ? ['href' => route('linimasa'), 'label' => __('Linimasa')] : null,
        'eyebrow' => __('Profil pendaki'),
        'title' => $user->name,
        'titleClass' => 'text-[clamp(2.1rem,8vw,3.5rem)]',
        'lead' => $user->bio,
        'width' => 'max-w-3xl',
        'seed' => 17 + ($user->id % 60),
    ])

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Counts and the one action on this page (follow, or edit your own bio). --}}
        <section class="rs-card p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center gap-4" aria-label="{{ __('Ringkasan profil') }}">
            <div class="self-center shrink-0">
                @include('linimasa.partials.avatar', ['name' => $user->name, 'photo' => $profile['avatar_url'] ?? null, 'size' => 'xl'])
            </div>
            <dl class="grid grid-cols-3 gap-2 text-center flex-1">
                <div>
                    <dt class="text-sm rs-muted min-h-[44px] flex items-center justify-center">{{ __('account.linimasa.posts') }}</dt>
                    <dd class="rs-display rs-num text-3xl text-[#053b30]">{{ $profile['posts_count'] }}</dd>
                </div>
                <div>
                    <dt class="text-sm"><a href="{{ route('profiles.followers', $user->id) }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] underline underline-offset-4 hover:text-[#053b30]">{{ __('Pengikut') }}</a></dt>
                    <dd class="rs-display rs-num text-3xl text-[#053b30]" data-followers-count="{{ $user->id }}">{{ $profile['followers_count'] }}</dd>
                </div>
                <div>
                    <dt class="text-sm"><a href="{{ route('profiles.following', $user->id) }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] underline underline-offset-4 hover:text-[#053b30]">{{ __('Mengikuti') }}</a></dt>
                    <dd class="rs-display rs-num text-3xl text-[#053b30]">{{ $profile['following_count'] }}</dd>
                </div>
            </dl>
            <div class="flex flex-col items-stretch sm:items-end gap-2">
                @if($profile['is_me'])
                <a href="{{ route('settings') }}#profile" class="rs-btn-ghost rs-btn-sm">{{ __('Ubah profil dan foto') }}</a>
                @elseif(auth()->check())
                @include('linimasa.partials.follow-button', ['userId' => $user->id, 'following' => $profile['is_following'], 'main' => true, 'name' => $user->name])
                @if($profile['follows_me'])
                <span class="rs-chip rs-chip-plain self-center sm:self-end">{{ __('Mengikutimu') }}</span>
                @endif
                @endif
            </div>
        </section>

        {{-- Hiking record: worked out from issued certificates (BadgeService), so it needs no editing by the hiker. --}}
        @php
            $hs = $hiking['stats'];
            $isEn = app()->getLocale() === 'en';
            $num = fn ($v) => number_format((float) $v, 0, $isEn ? '.' : ',', $isEn ? ',' : '.');
            $earned = array_values(array_filter($hiking['badges'], fn ($b) => $b['earned']));
        @endphp
        <section aria-labelledby="hiking-title">
            <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-1">
                <h2 id="hiking-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Catatan pendakian') }}</h2>
                <p class="text-sm rs-muted">{{ __('Bergabung :date', ['date' => $user->created_at?->translatedFormat('F Y')]) }}</p>
            </div>

            @if($hs['certificates'] === 0 && $hs['reports'] === 0)
            <div class="mt-4 rs-card p-6">
                <p class="rs-muted">{{ $profile['is_me'] ? __('Kamu belum punya sertifikat pendakian. Badge muncul di sini setelah sertifikat pertamamu terbit.') : __(':name belum punya sertifikat pendakian.', ['name' => $user->name]) }}</p>
                @if($profile['is_me'])
                <a href="{{ route('certificates.create') }}" class="rs-btn mt-4 w-full sm:w-auto">{{ __('Ajukan sertifikat') }}</a>
                @endif
            </div>
            @else
            <div class="mt-4">@include('certificates._title', ['title' => $hiking['title'], 'own' => $profile['is_me']])</div>
            <dl class="mt-4 rs-card p-4 sm:p-5 grid grid-cols-2 sm:grid-cols-4 gap-x-4 gap-y-4">
                <div><dt class="text-sm rs-muted">{{ __('Sertifikat') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $num($hs['certificates']) }}</dd></div>
                <div><dt class="text-sm rs-muted">{{ __('Gunung') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $num($hs['mountains']) }}</dd></div>
                @if($hs['highest_m'])
                <div><dt class="text-sm rs-muted">{{ __('Titik tertinggi') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $num($hs['highest_m']) }} <span class="text-xl">mdpl</span></dd></div>
                @endif
                @if($hs['climb_m'])
                <div><dt class="text-sm rs-muted">{{ __('Total tanjakan') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $num($hs['climb_m']) }} <span class="text-xl">m</span></dd></div>
                @endif
                @if($hs['reports'])
                <div><dt class="text-sm rs-muted">{{ __('Laporan jalur') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $num($hs['reports']) }}</dd></div>
                @endif
            </dl>

            <h3 class="mt-6 font-bold text-rs-ink">{{ __('Badge') }}</h3>
            <div class="mt-3">@include('certificates._badges', ['badges' => $profile['is_me'] ? $hiking['badges'] : $earned, 'locked' => $profile['is_me']])</div>

            @if($hiking['mountains'])
            <h3 class="mt-6 font-bold text-rs-ink">{{ __('Badge gunung') }}</h3>
            <ul class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($hiking['mountains'] as $mountain)
                <li class="rs-card rs-badge-earned p-3 sm:p-4 flex items-center gap-3 min-w-0">
                    <span class="rs-badge-mark" aria-hidden="true"><x-icon name="mountain" class="w-6 h-6" /></span>
                    <span class="min-w-0">
                        <span class="block font-bold text-rs-ink leading-tight [overflow-wrap:anywhere]">
                            @if($mountain['slug'])<a href="{{ route('mountains.show', $mountain['slug']) }}" class="underline decoration-rs-z7/40 underline-offset-4 hover:decoration-rs-z7">{{ $mountain['name'] }}</a>@else{{ $mountain['name'] }}@endif
                        </span>
                        <span class="block text-sm text-rs-muted leading-snug">{{ $mountain['count'] > 1 ? __('Didaki :count kali', ['count' => $mountain['count']]) : __('Didaki 1 kali') }}</span>
                    </span>
                    @if($mountain['count'] > 1)
                    <span class="ml-auto rs-display rs-num text-2xl text-rs-z9 leading-none" aria-hidden="true">×{{ $mountain['count'] }}</span>
                    @endif
                </li>
                @endforeach
            </ul>
            @endif
            <p class="mt-4 text-sm rs-muted leading-relaxed">{{ __('Dihitung dari sertifikat pendakian dan laporan jalur yang sudah ditinjau admin.') }}
                @if($profile['is_me'])<a href="{{ route('certificates.create') }}" class="font-semibold text-[#047857] underline underline-offset-4">{{ __('Buka sertifikatku') }}</a>@endif
            </p>
            @endif
        </section>

        <section aria-labelledby="posts-title">
            <h2 id="posts-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('account.linimasa.posts') }}</h2>
            @if(empty($cards))
            <div class="mt-4 rs-card p-6">
                <p class="rs-muted">{{ $profile['is_me'] ? __('Kamu belum mengirim apa pun ke linimasa.') : __(':name belum mengirim apa pun ke linimasa.', ['name' => $user->name]) }}</p>
                @if($profile['is_me'])
                <a href="{{ route('linimasa') }}#tulis" class="rs-btn mt-4 w-full sm:w-auto">{{ __('Tulis kiriman pertama') }}</a>
                @endif
            </div>
            @else
            <ul class="mt-4 space-y-4" data-feed>
                @include('linimasa.partials.cards', ['cards' => $cards, 'more' => $more])
            </ul>
            @endif
        </section>
    </div>
</div>
@endsection
