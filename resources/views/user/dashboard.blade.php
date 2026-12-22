@extends('layouts.app')

@section('title', __('Dashboard'))

@php
    $isEn = app()->getLocale() === 'en';
    $fmt = fn ($n) => number_format((float) $n, 0, $isEn ? '.' : ',', $isEn ? ',' : '.');
    $level = fn ($l) => match ($l) { 'Mudah' => 1, 'Sedang' => 2, 'Sulit' => 3, default => 4 };
    $statItems = [
        ['id' => 'stat-favorites', 'value' => $stats['favorites'], 'label' => __('jalur favorit'), 'href' => route('user.favorites')],
        ['id' => 'stat-searches', 'value' => $stats['searches'], 'label' => __('pencarian tersimpan'), 'href' => route('user.history')],
        ['id' => 'stat-comments', 'value' => $stats['comments'], 'label' => __('komentar ditulis'), 'href' => null],
        ['id' => 'stat-ratings', 'value' => $stats['ratings'], 'label' => __('nilai bintang diberikan'), 'href' => null],
    ];
    $routeTotal = \App\Models\HikingRoute::count();
    $hs = $hiking['stats'];
    $earnedBadges = array_values(array_filter($hiking['badges'], fn ($b) => $b['earned']));
    $typeLabels = ['status' => __('Status'), 'photo' => __('Foto'), 'video' => __('Video'), 'recording' => __('Rekaman'), 'story' => __('Cerita')];
    // Every status carries a word, never colour alone (rs-chip). Same wording as /akun/kiriman.
    $submissionStatuses = [
        \App\Models\HikingRoute::PENDING => ['chip' => 'rs-chip-warn', 'label' => __('Menunggu admin'), 'icon' => 'clock'],
        \App\Models\HikingRoute::PUBLISHED => ['chip' => 'rs-chip-ok', 'label' => __('Tampil'), 'icon' => 'check'],
        \App\Models\HikingRoute::REJECTED => ['chip' => 'rs-chip-bad', 'label' => __('Ditolak'), 'icon' => 'x'],
    ];
    // Stored in UTC; shown in the timezone the plan and forecast pages use, with its name.
    $when = fn ($time) => $time->copy()->timezone(\App\Services\RouteConditionsService::TIMEZONE)->translatedFormat('d M Y, H:i') . ' WIB';
    $headActions = array_values(array_filter([
        ['href' => route('search.index'), 'label' => __('Cari jalur'), 'style' => 'sign', 'icon' => 'search'],
        ['href' => route('certificates.create'), 'label' => __('Sertifikatku'), 'icon' => 'check-badge'],
        Route::has('settings') ? ['href' => route('settings'), 'label' => __('Pengaturan akun'), 'icon' => 'cog'] : null,
        $user->isAdmin() ? ['href' => route('admin.dashboard'), 'label' => __('Panel admin'), 'icon' => 'shield-check'] : null,
    ]));
@endphp

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'eyebrow' => __('Dashboard'),
        'title' => __('Halo, :name.', ['name' => \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before(trim($user->name) . ' ', ' '), 20, '')]),
        'lead' => __('Jalur favorit, catatan pendakian, linimasa, dan kiriman jalurmu ada di sini.'),
        'actions' => $headActions,
        'seed' => 79,
    ])

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Numbers from your own account, refreshed while the page is open. --}}
        <section class="rs-card -mt-5 sm:-mt-7 relative" aria-labelledby="stats-title">
            <h2 id="stats-title" class="sr-only">{{ __('Ringkasan akunmu') }}</h2>
            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-px bg-[#ece9de] rounded-xl overflow-hidden">
                @foreach($statItems as $item)
                <div class="flex flex-col-reverse justify-end bg-white p-4 sm:p-6 min-w-0">
                    <dt class="mt-1 text-sm rs-muted">
                        @if($item['href'])<a href="{{ $item['href'] }}" class="underline decoration-[#dcd8c9] underline-offset-4 hover:text-[#053b30]">{{ $item['label'] }}</a>@else{{ $item['label'] }}@endif
                    </dt>
                    <dd class="rs-display rs-num text-4xl sm:text-5xl leading-none text-[#053b30] transition-colors" id="{{ $item['id'] }}">{{ $fmt($item['value']) }}</dd>
                </div>
                @endforeach
            </dl>
        </section>
        <p class="mt-2 text-xs rs-muted text-right" aria-live="polite"><span id="last-update">{{ __('Angka diperbarui otomatis selama halaman ini terbuka.') }}</span></p>

        <div class="mt-8 lg:grid lg:grid-cols-12 lg:gap-8">
            {{-- Favourites --}}
            <section class="lg:col-span-7 min-w-0" aria-labelledby="fav-title">
                <div class="flex items-end justify-between gap-3">
                    <h2 id="fav-title" class="rs-display uppercase text-3xl sm:text-4xl leading-none text-[#053b30]">{{ __('Jalur favorit') }}</h2>
                    <a href="{{ route('user.favorites') }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] hover:text-[#053b30] shrink-0">{{ __('Lihat semua') }}</a>
                </div>

                @if($recentFavorites->count() > 0)
                <ul class="mt-3 rs-card divide-y divide-[#ece9de]">
                    @foreach($recentFavorites as $route)
                    <li data-favorite="{{ $route->id }}">
                        <a href="{{ route('routes.show', $route) }}" class="flex items-center gap-4 px-4 pt-4 pb-1 sm:px-5 min-w-0 hover:bg-[#faf9f4]">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-[#053b30] truncate" title="{{ $route->name }}">{{ $route->name }}</p>
                                <p class="mt-1 text-sm rs-muted flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <span class="rs-num">{{ $route->formatted_distance }}</span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="rs-diff" aria-hidden="true">@for($i = 1; $i <= 4; $i++)<i class="{{ $i <= $level($route->difficulty_level) ? 'on' : '' }}"></i>@endfor</span>
                                        {{ __($route->difficulty_level) }}
                                    </span>
                                </p>
                            </div>
                            <x-icon name="chevron-right" class="w-5 h-5 text-[#7c8c84] shrink-0" />
                        </a>
                        {{-- What a saved trail is for: plan the day, take the track along. --}}
                        <p class="px-4 sm:px-5 pb-2 flex flex-wrap gap-x-5 text-sm">
                            <a href="{{ route('routes.plan', $route) }}" class="inline-flex items-center gap-1.5 min-h-[44px] font-semibold text-[#047857] underline decoration-[#047857]/40 underline-offset-4 hover:text-[#053b30]">
                                <x-icon name="calendar" class="w-4 h-4 shrink-0" />{{ __('Buat rencana pendakian') }}<span class="sr-only">: {{ $route->name }}</span>
                            </a>
                            @if($route->activeGpxVersion && ! $route->gpxDownloadBlocked())
                            <a href="{{ route('routes.provenance.download-version', [$route, $route->activeGpxVersion]) }}" class="inline-flex items-center gap-1.5 min-h-[44px] font-semibold text-[#047857] underline decoration-[#047857]/40 underline-offset-4 hover:text-[#053b30]">
                                <x-icon name="download" class="w-4 h-4 shrink-0" />{{ __('Unduh GPX') }}<span class="sr-only">: {{ $route->name }}</span>
                            </a>
                            @endif
                        </p>
                    </li>
                    @endforeach
                </ul>
                @else
                <div class="mt-3 rs-card p-6">
                    <p class="font-semibold">{{ __('Belum ada jalur favorit.') }}</p>
                    <p class="mt-1 rs-muted">{{ __('Ketuk ikon hati di halaman jalur untuk menyimpannya di sini.') }}</p>
                    <a href="{{ route('routes.index') }}" class="rs-btn mt-4">{{ __('Lihat semua jalur') }}</a>
                </div>
                @endif
            </section>

            {{-- Recent searches --}}
            <section class="lg:col-span-5 min-w-0 mt-10 lg:mt-0" aria-labelledby="search-title">
                <div class="flex items-end justify-between gap-3">
                    <h2 id="search-title" class="rs-display uppercase text-3xl sm:text-4xl leading-none text-[#053b30]">{{ __('Pencarian terakhir') }}</h2>
                    <a href="{{ route('user.history') }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] hover:text-[#053b30] shrink-0">{{ __('Semua') }}</a>
                </div>

                @if($recentSearches->count() > 0)
                <ul class="mt-3 rs-card divide-y divide-[#ece9de]">
                    @foreach($recentSearches as $search)
                    <li>
                        <form action="{{ route('search.submit') }}" method="POST">
                            @csrf
                            <input type="hidden" name="query" value="{{ $search->query }}">
                            <button type="submit" class="w-full text-left flex items-center gap-3 p-4 sm:px-5 min-w-0 hover:bg-[#faf9f4]" title="{{ __('Cari lagi') }}: {{ $search->query }}">
                                <x-icon name="search" class="w-4 h-4 text-[#047857] shrink-0" />
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold truncate">{{ $search->query }}</span>
                                    <span class="block mt-0.5 text-sm rs-muted">{{ __(':count hasil', ['count' => $search->results_count]) }} · {{ $search->created_at->diffForHumans() }}</span>
                                </span>
                            </button>
                        </form>
                    </li>
                    @endforeach
                </ul>
                @else
                <div class="mt-3 rs-card p-6">
                    <p class="font-semibold">{{ __('Belum ada riwayat pencarian.') }}</p>
                    <p class="mt-1 rs-muted">{{ __('Coba tulis "jalur landai untuk pemula" di halaman cari.') }}</p>
                </div>
                @endif
            </section>
        </div>

        {{-- Saved trip plans (TripPlan): the inputs only, the schedule is worked out again on the plan page. --}}
        <section id="rencana-tersimpan" class="mt-10 min-w-0" aria-labelledby="plans-title" data-dash="plans">
            <h2 id="plans-title" class="rs-display uppercase text-3xl sm:text-4xl leading-none text-[#053b30]">{{ __('Rencana tersimpan') }}</h2>
            @if($tripPlans->count() > 0)
            <ul class="mt-3 rs-card divide-y divide-[#ece9de]">
                @foreach($tripPlans as $plan)
                <li class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2" data-plan="{{ $plan->id }}">
                    <div class="min-w-0">
                        <a href="{{ route('routes.plan', [$plan->route] + $plan->planQuery()) }}" class="font-semibold text-[#053b30] underline decoration-[#dcd8c9] underline-offset-4 hover:decoration-[#047857] break-words">{{ $plan->route->name }}</a>
                        <p class="mt-1 text-sm rs-muted flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span>{{ $plan->hike_date->copy()->locale(app()->getLocale())->translatedFormat('l, j F Y') }}</span>
                            <span class="rs-num">{{ __('mulai :t', ['t' => str_replace(':', $isEn ? ':' : '.', $plan->start)]) }}</span>
                            @if($plan->stops > 0)<span>{{ __(':n pos', ['n' => $plan->stops]) }}</span>@endif
                            @if($plan->load > 0)<span>{{ __('tas :kg kg', ['kg' => $plan->load]) }}</span>@endif
                            @if($plan->isPast())<span class="rs-chip rs-chip-plain">{{ __('Tanggal sudah lewat') }}</span>@endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('user.plans.destroy', $plan->id) }}" class="shrink-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center min-h-[44px] font-semibold text-[#991b1b] underline underline-offset-4">{{ __('Hapus') }}<span class="sr-only">: {{ $plan->route->name }}</span></button>
                    </form>
                </li>
                @endforeach
            </ul>
            @else
            <div class="mt-3 rs-card p-6">
                <p class="font-semibold">{{ __('Belum ada rencana tersimpan.') }}</p>
                <p class="mt-1 rs-muted">{{ __('Buka halaman jalur, pilih Buat rencana pendakian, lalu tekan Simpan ke akunku.') }}</p>
            </div>
            @endif
        </section>

        <div class="mt-10 lg:grid lg:grid-cols-12 lg:gap-8">
            {{-- Hiking record: title, numbers and badges from issued certificates (BadgeService). --}}
            <section class="lg:col-span-7 min-w-0" aria-labelledby="hiking-title" data-dash="hiking">
                <div class="flex items-end justify-between gap-3">
                    <h2 id="hiking-title" class="rs-display uppercase text-3xl sm:text-4xl leading-none text-[#053b30]">{{ __('Catatan pendakian') }}</h2>
                    <a href="{{ route('certificates.create') }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] hover:text-[#053b30] shrink-0">{{ __('Sertifikatku') }}</a>
                </div>

                @if($pendingCertificates > 0)
                <p class="mt-3"><span class="rs-chip rs-chip-warn" data-pending-certificates><x-icon name="clock" class="w-4 h-4" />{{ __(':count sertifikat menunggu ditinjau admin', ['count' => $fmt($pendingCertificates)]) }}</span></p>
                @endif

                @if($hs['certificates'] === 0 && $hs['reports'] === 0)
                <div class="mt-3 rs-card p-6">
                    <p class="font-semibold">{{ __('Belum ada sertifikat yang terbit.') }}</p>
                    <p class="mt-1 rs-muted">{{ __('Kirim foto puncakmu untuk diperiksa admin. Gelar dan badge muncul di sini setelah sertifikat pertamamu terbit.') }}</p>
                    <a href="{{ route('certificates.create') }}" class="rs-btn mt-4 w-full sm:w-auto">{{ __('Ajukan sertifikat') }}</a>
                </div>
                @else
                <div class="mt-3">@include('certificates._title', ['title' => $hiking['title'], 'own' => true])</div>
                <dl class="mt-3 rs-card p-4 sm:p-5 grid grid-cols-2 sm:grid-cols-4 gap-x-4 gap-y-4">
                    <div><dt class="text-sm rs-muted">{{ __('Sertifikat') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $fmt($hs['certificates']) }}</dd></div>
                    <div><dt class="text-sm rs-muted">{{ __('Gunung') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $fmt($hs['mountains']) }}</dd></div>
                    @if($hs['highest_m'])
                    <div><dt class="text-sm rs-muted">{{ __('Titik tertinggi') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $fmt($hs['highest_m']) }} <span class="text-xl">mdpl</span></dd></div>
                    @endif
                    @if($hs['climb_m'])
                    <div><dt class="text-sm rs-muted">{{ __('Total tanjakan') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $fmt($hs['climb_m']) }} <span class="text-xl">m</span></dd></div>
                    @endif
                    @if($hs['reports'])
                    <div><dt class="text-sm rs-muted">{{ __('Laporan jalur') }}</dt><dd class="rs-display rs-num text-3xl text-[#053b30] leading-none mt-1">{{ $fmt($hs['reports']) }}</dd></div>
                    @endif
                </dl>
                @if($earnedBadges)
                <div class="mt-3">@include('certificates._badges', ['badges' => array_slice($earnedBadges, 0, 4), 'locked' => false])</div>
                @endif
                <p class="mt-2 text-sm rs-muted">
                    {{ __(':have dari :all badge didapat.', ['have' => count($earnedBadges), 'all' => count($hiking['badges'])]) }}
                    <a href="{{ route('profiles.show', $user->id) }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] underline decoration-[#047857]/40 underline-offset-4 hover:text-[#053b30]">{{ __('Lihat semua badge') }}</a>
                </p>
                @endif
            </section>

            {{-- Linimasa: own counts, new notifications, last posts. --}}
            <section class="lg:col-span-5 min-w-0 mt-10 lg:mt-0" aria-labelledby="social-title" data-dash="linimasa">
                <div class="flex items-end justify-between gap-3">
                    <h2 id="social-title" class="rs-display uppercase text-3xl sm:text-4xl leading-none text-[#053b30]">{{ __('Linimasa') }}</h2>
                    <a href="{{ route('linimasa') }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] hover:text-[#053b30] shrink-0">{{ __('Buka linimasa') }}</a>
                </div>

                <div class="mt-3 rs-card">
                    <dl class="grid grid-cols-3 gap-2 text-center p-4 sm:p-5">
                        <div>
                            <dt class="text-sm"><a href="{{ route('profiles.show', $user->id) }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] underline underline-offset-4 hover:text-[#053b30]">{{ __('account.linimasa.posts') }}</a></dt>
                            <dd class="rs-display rs-num text-3xl text-[#053b30]">{{ $fmt($social['profile']['posts_count']) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm"><a href="{{ route('profiles.followers', $user->id) }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] underline underline-offset-4 hover:text-[#053b30]">{{ __('Pengikut') }}</a></dt>
                            <dd class="rs-display rs-num text-3xl text-[#053b30]">{{ $fmt($social['profile']['followers_count']) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm"><a href="{{ route('profiles.following', $user->id) }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] underline underline-offset-4 hover:text-[#053b30]">{{ __('Mengikuti') }}</a></dt>
                            <dd class="rs-display rs-num text-3xl text-[#053b30]">{{ $fmt($social['profile']['following_count']) }}</dd>
                        </div>
                    </dl>

                    @if($social['posts']->count() > 0)
                    <ul class="border-t border-[#ece9de] divide-y divide-[#ece9de]">
                        @foreach($social['posts'] as $post)
                        <li>
                            <a href="{{ route('posts.show', $post->id) }}" class="block p-4 sm:px-5 min-w-0 hover:bg-[#faf9f4]">
                                <span class="block font-semibold text-[#053b30] truncate">{{ filled($post->body) ? \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $post->body), 80) : ($typeLabels[$post->type] ?? __('account.linimasa.posts')) }}</span>
                                <span class="block mt-0.5 text-sm rs-muted">@if(filled($post->body)){{ $typeLabels[$post->type] ?? __('account.linimasa.posts') }} · @endif<span class="rs-num">{{ $fmt($post->likes_count) }}</span> {{ __('suka') }} · <span class="rs-num">{{ $fmt($post->comments_count) }}</span> {{ __('komentar') }} · {{ $post->created_at?->diffForHumans() }}</span>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                    @else
                    <div class="border-t border-[#ece9de] p-4 sm:p-5">
                        <p class="rs-muted">{{ __('Kamu belum mengirim apa pun ke linimasa.') }}</p>
                        <a href="{{ route('linimasa') }}#tulis" class="rs-btn-ghost rs-btn-sm mt-3 w-full sm:w-auto">{{ __('Tulis kiriman pertama') }}</a>
                    </div>
                    @endif

                    <p class="border-t border-[#ece9de] px-4 sm:px-5 py-1 flex flex-wrap gap-x-5 text-sm">
                        <a href="{{ route('linimasa.notifications') }}" class="inline-flex items-center gap-1.5 min-h-[44px] font-semibold text-[#047857] hover:text-[#053b30]" data-unread="{{ $social['unread'] }}">
                            <x-icon name="heart-outline" class="w-4 h-4 shrink-0" />
                            @if($social['unread'] > 0)<span class="rs-chip rs-chip-ok">{{ __(':count notifikasi baru', ['count' => $fmt($social['unread'])]) }}</span>@else{{ __('Notifikasi') }}@endif
                        </a>
                        <a href="{{ route('account.saved') }}" class="inline-flex items-center gap-1.5 min-h-[44px] font-semibold text-[#047857] hover:text-[#053b30]">
                            <x-icon name="bookmark" class="w-4 h-4 shrink-0" />{{ __('Kiriman disimpan') }}
                        </a>
                    </p>
                </div>
            </section>
        </div>

        <div class="mt-10 lg:grid lg:grid-cols-12 lg:gap-8">
            {{-- Own uploads and app recordings with the admin review status. --}}
            <section class="lg:col-span-7 min-w-0" aria-labelledby="submissions-title" data-dash="submissions">
                <div class="flex items-end justify-between gap-3">
                    <h2 id="submissions-title" class="rs-display uppercase text-3xl sm:text-4xl leading-none text-[#053b30]">{{ __('Kiriman jalurku') }}</h2>
                    @if($submissionTotal > 0)
                    <a href="{{ route('account.submissions') }}" class="inline-flex items-center gap-1 min-h-[44px] font-semibold text-[#047857] hover:text-[#053b30] shrink-0">{{ __('Lihat semua') }} <span class="rs-num">({{ $fmt($submissionTotal) }})</span></a>
                    @endif
                </div>

                @if($submissions->count() > 0)
                <ul class="mt-3 rs-card divide-y divide-[#ece9de]">
                    @foreach($submissions as $item)
                    @php $status = $submissionStatuses[$item->review_status] ?? $submissionStatuses[\App\Models\HikingRoute::PENDING]; @endphp
                    <li class="p-4 sm:px-5" data-submission="{{ $item->review_status }}">
                        <div class="flex flex-col min-[420px]:flex-row min-[420px]:items-start min-[420px]:justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold text-[#053b30] break-words">
                                    @if($item->review_status === \App\Models\HikingRoute::PUBLISHED)<a href="{{ route('routes.show', $item) }}" class="underline decoration-[#dcd8c9] underline-offset-4 hover:decoration-[#047857]">{{ $item->name }}</a>@else{{ $item->name }}@endif
                                </p>
                                <p class="mt-1 text-sm rs-muted flex flex-wrap gap-x-3 gap-y-1">
                                    <span>{{ $item->source === 'recording' ? __('Rekaman aplikasi') : __('Upload GPX') }}</span>
                                    <span>{{ __('Dikirim :date', ['date' => $item->created_at?->translatedFormat('d M Y')]) }}</span>
                                </p>
                            </div>
                            <span class="rs-chip {{ $status['chip'] }} self-start shrink-0"><x-icon :name="$status['icon']" class="w-4 h-4" />{{ $status['label'] }}</span>
                        </div>
                        @if($item->review_status === \App\Models\HikingRoute::REJECTED && filled($item->review_note))
                        <p class="mt-2 rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-sm text-[#7f1d1d]"><span class="font-semibold">{{ __('Catatan admin') }}:</span> <span class="break-words">{{ $item->review_note }}</span></p>
                        @endif
                    </li>
                    @endforeach
                </ul>
                @else
                <div class="mt-3 rs-card p-6">
                    <p class="font-semibold">{{ __('Belum ada kiriman') }}</p>
                    <p class="mt-1 rs-muted">{{ __('Unggah file GPX dari pendakianmu, atau rekam jalur dengan aplikasi Android lalu kirim dari sana.') }}</p>
                    <a href="{{ route('routes.create') }}" class="rs-btn-ghost rs-btn-sm mt-4 w-full sm:w-auto">{{ __('Unggah file GPX') }}</a>
                </div>
                @endif
            </section>

            {{-- Live position links that are still open. They start in the Android app. --}}
            <section class="lg:col-span-5 min-w-0 mt-10 lg:mt-0" aria-labelledby="live-title" data-dash="live">
                <div class="flex items-end justify-between gap-3">
                    <h2 id="live-title" class="rs-display uppercase text-3xl sm:text-4xl leading-none text-[#053b30]">{{ __('Lacak posisi') }}</h2>
                    <a href="{{ route('live.enter') }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] hover:text-[#053b30] shrink-0">{{ __('Buka tautan lacak') }}</a>
                </div>

                @if($liveShares->count() > 0)
                <ul class="mt-3 space-y-3">
                    @foreach($liveShares as $share)
                    <li class="rs-card p-4 sm:p-5" @if($share->isOverdue()) style="border: 2px solid #b91c1c" @endif data-live-share="{{ $share->isOverdue() ? 'overdue' : 'active' }}">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="font-semibold text-[#053b30] break-words min-w-0">{{ filled($share->label) ? $share->label : __('Berbagi lokasi') }}</p>
                            @if($share->isOverdue())
                            <span class="rs-chip rs-chip-bad shrink-0"><x-icon name="exclamation" class="w-4 h-4" />{{ __('Lewat jam kembali') }}</span>
                            @else
                            <span class="rs-chip rs-chip-ok shrink-0"><x-icon name="location-marker" class="w-4 h-4" />{{ __('Aktif') }}</span>
                            @endif
                        </div>
                        <dl class="mt-2 text-sm space-y-1">
                            <div class="flex flex-wrap gap-x-2"><dt class="rs-muted">{{ __('Posisi terakhir') }}</dt><dd class="font-semibold">{{ $share->position_at ? $share->position_at->diffForHumans() : __('belum ada') }}</dd></div>
                            @if($share->due_back_at)
                            <div class="flex flex-wrap gap-x-2"><dt class="rs-muted">{{ __('Rencana tiba di basecamp') }}</dt><dd class="font-semibold rs-num">{{ $when($share->due_back_at) }}</dd></div>
                            @endif
                            <div class="flex flex-wrap gap-x-2"><dt class="rs-muted">{{ __('Tautan berlaku sampai') }}</dt><dd class="font-semibold rs-num">{{ $when($share->expires_at) }}</dd></div>
                        </dl>
                        @if($share->isOverdue())
                        <p class="mt-2 text-sm text-[#7f1d1d]">{{ __('Sudah turun? Hentikan berbagi lokasi di aplikasi supaya orang di rumah tahu kamu aman.') }}</p>
                        @endif
                        <a href="{{ $share->url() }}" class="mt-2 inline-flex items-center gap-1.5 min-h-[44px] font-semibold text-[#047857] underline decoration-[#047857]/40 underline-offset-4 hover:text-[#053b30]">{{ __('Lihat halaman yang dibuka keluarga') }}</a>
                    </li>
                    @endforeach
                </ul>
                @else
                <div class="mt-3 rs-card p-6">
                    <p class="font-semibold">{{ __('Tidak ada tautan lacak yang aktif.') }}</p>
                    <p class="mt-1 rs-muted">{{ __('Tautan lacak dimulai dari aplikasi Android saat kamu berangkat. Keluarga membukanya di browser tanpa akun, dan tautan yang masih berjalan tampil di sini.') }}</p>
                </div>
                @endif
            </section>
        </div>

        {{-- Next steps --}}
        <section class="mt-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" aria-label="{{ __('Lanjut ke') }}">
            <a href="{{ route('routes.index') }}" class="rs-card p-5 flex items-center gap-4 hover:border-[#047857] min-w-0">
                <x-icon name="map" class="w-7 h-7 text-[#047857] shrink-0" />
                <span class="min-w-0">
                    <span class="block font-semibold">{{ __('Semua jalur') }}</span>
                    <span class="block text-sm rs-muted">{{ __(':count jalur dengan data GPX', ['count' => $fmt($routeTotal)]) }}</span>
                </span>
            </a>
            <a href="{{ route('routes.create') }}" class="rs-card p-5 flex items-center gap-4 hover:border-[#047857] min-w-0">
                <x-icon name="upload" class="w-7 h-7 text-[#047857] shrink-0" />
                <span class="min-w-0">
                    <span class="block font-semibold">{{ __('Upload GPX') }}</span>
                    <span class="block text-sm rs-muted">{{ __('Tambahkan jalur dari file GPX') }}</span>
                </span>
            </a>
            <a href="{{ route('account.submissions') }}" class="rs-card p-5 flex items-center gap-4 hover:border-[#047857] min-w-0 sm:col-span-2 lg:col-span-1">
                <x-icon name="clipboard-list" class="w-7 h-7 text-[#047857] shrink-0" />
                <span class="min-w-0">
                    <span class="block font-semibold">{{ __('Kiriman jalurku') }}</span>
                    <span class="block text-sm rs-muted">{{ __('Status upload dan rekaman dari aplikasi') }}</span>
                </span>
            </a>
        </section>

        {{-- What only the Android app does (GPS and phone-to-phone radios); the web covers the rest. --}}
        <section class="mt-10 rs-card p-5 sm:p-7 md:grid md:grid-cols-12 md:gap-8" aria-labelledby="app-only-title" data-app-only>
            <div class="md:col-span-5">
                <h2 id="app-only-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Di aplikasi Android') }}</h2>
                <p class="mt-2 rs-muted">{{ __('Fitur berikut memakai GPS, Bluetooth, dan Wi-Fi di HP, jadi hanya tersedia di aplikasi.') }}</p>
                <a href="https://app.rutestrip.ai.id" rel="noopener" class="mt-3 inline-flex items-center gap-1.5 min-h-[44px] font-semibold text-[#047857] underline decoration-[#047857]/40 underline-offset-4 hover:text-[#053b30]">
                    {{ __('Lihat semua fitur aplikasi') }}
                </a>
            </div>
            <ul class="mt-4 md:mt-0 md:col-span-7 space-y-3">
                @foreach([
                    ['location-marker', __('Rekam jejak GPS selama mendaki, tetap berjalan saat layar mati.')],
                    ['users', __('Rombongan tanpa internet: obrolan, posisi teman, dan SOS antar-HP lewat Bluetooth atau Wi-Fi.')],
                    ['mountain', __('Putar ulang rekaman pendakianmu sendiri dalam 3D.')],
                ] as [$icon, $text])
                <li class="flex items-start gap-3">
                    <x-icon :name="$icon" class="w-5 h-5 mt-0.5 text-[#047857] shrink-0" />
                    <span>{{ $text }}</span>
                </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const url = @js(route('user.dashboard.stats'));
    const updated = @js(__('Diperbarui pukul :time'));
    const ids = { favorites: 'stat-favorites', searches: 'stat-searches', comments: 'stat-comments', ratings: 'stat-ratings' };

    function refresh() {
        if (document.hidden) return; // no polling while the tab is in the background
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then((r) => r.ok ? r.json() : Promise.reject(r.status))
            .then((data) => {
                Object.entries(ids).forEach(([key, id]) => {
                    const el = document.getElementById(id);
                    const value = Number(data[key] ?? 0).toLocaleString(document.documentElement.lang);
                    if (el && el.textContent !== value) {
                        el.textContent = value;
                        el.style.color = '#047857';
                        setTimeout(() => { el.style.color = ''; }, 800);
                    }
                });
                document.getElementById('last-update').textContent = updated.replace(':time', data.timestamp);
            })
            .catch(() => {});
    }
    setInterval(refresh, 10000);
    setTimeout(refresh, 2000);
})();
</script>
@endpush
@endsection
