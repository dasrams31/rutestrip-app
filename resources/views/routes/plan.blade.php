@extends('layouts.app')

@section('title', __('Rencana pendakian :name', ['name' => $route->name]))
@section('canonical', route('routes.plan', $route))
{{-- Every date and start time is its own address: keep them out of search results. --}}
@section('robots', 'noindex, follow')
@section('meta_description', __('Susun rencana pendakian :name: jam mulai, perkiraan tiba di puncak, jam balik, prakiraan cuaca, dan daftar bawaan.', ['name' => $route->name]))

@php
    $isEn = app()->getLocale() === 'en';
    $clock = fn ($time) => $time ? $time->format($isEn ? 'H:i' : 'H.i') : null;
    $span = function (int $minutes) {
        $minutes = abs($minutes);
        return __(':h j :m mnt', ['h' => intdiv($minutes, 60), 'm' => $minutes % 60]);
    };
    $dateText = $input['date']->copy()->locale(app()->getLocale())->translatedFormat('l, j F Y');
    $dateValue = $input['date']->format('Y-m-d');
    $today = \Carbon\Carbon::now(\App\Services\RouteConditionsService::TIMEZONE);
    $version = $route->activeGpxVersion;
    $returns = $schedule['returns'] ?? true;
    $paces = [
        'cepat'  => __('Cepat: hampir tanpa berhenti (waktu Naismith)'),
        'biasa'  => __('Biasa: dengan istirahat singkat (Naismith + 25%)'),
        'santai' => __('Santai: rombongan besar atau pemula (Naismith + 50%)'),
    ];

    // The text for the people at home: only what they need to know when to worry.
    $shareLines = [__('Rencana pendakian :name', ['name' => $route->name]), $dateText];
    if ($schedule) {
        $shareLines[] = __('Mulai dari basecamp: :t', ['t' => $clock($schedule['start'])]);
        $shareLines[] = ($returns ? __('Perkiraan tiba di puncak: :t', ['t' => $clock($schedule['top'])]) : __('Perkiraan tiba di ujung jalur: :t', ['t' => $clock($schedule['top'])]));
        if ($returns) {
            $shareLines[] = __('Perkiraan tiba lagi di basecamp: :t', ['t' => $clock($schedule['back'])]);
        }
        if ($returns && $schedule['turn']) {
            $shareLines[] = __('Jam balik paling lambat: :t', ['t' => $clock($schedule['turn'])]);
        }
    }
    $shareLines[] = $planUrl;
    $shareText = implode("\n", $shareLines);
@endphp

@include('partials.rs-kit')

@section('content')
<div class="rs-app overflow-x-clip">
    <section class="rs-on-dark relative overflow-hidden bg-rs-z9 text-white -mt-4">
        @include('partials.rs-contours', ['seed' => $route->id % 29 + 5, 'tone' => 'dark', 'class' => 'absolute inset-0 w-full h-full pointer-events-none'])
        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 pb-7 sm:pt-8 sm:pb-10">
            <a href="{{ route('routes.show', $route) }}" class="inline-flex items-center gap-2 min-h-[44px] -ml-1 px-1 text-sm font-semibold text-[#a7f3d0] hover:text-white">
                <x-icon name="arrow-left" class="w-4 h-4 shrink-0" /> <span>{{ __('Kembali ke halaman jalur') }}</span>
            </a>
            <p class="mt-2 text-sm sm:text-base font-semibold text-[#d1fae5]">{{ __('Rencana pendakian') }}</p>
            <h1 class="rs-display mt-1 uppercase text-[clamp(2rem,8vw,3.75rem)] leading-[0.94] [text-wrap:balance] break-words">{{ $route->name }}</h1>
            <p class="mt-3 text-lg text-[#d1fae5]">{{ $dateText }}</p>
        </div>
    </section>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-5 sm:space-y-6">

        {{-- The three inputs. A plain GET form: the result is a link that can be shared. --}}
        <section class="rs-card p-4 sm:p-6" aria-labelledby="plan-form-title">
            <h2 id="plan-form-title" class="rs-display uppercase text-2xl text-rs-z9 leading-none">{{ __('Kapan dan seberapa cepat') }}</h2>
            <form method="GET" action="{{ route('routes.plan', $route) }}" class="mt-4 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_2fr] gap-4 items-end">
                <div>
                    <label for="tanggal" class="rs-label">{{ __('Tanggal') }}</label>
                    <input type="date" name="tanggal" id="tanggal" value="{{ $dateValue }}" min="{{ $today->format('Y-m-d') }}"
                           max="{{ $today->copy()->addDays(\App\Services\TripPlanService::MAX_DAYS_AHEAD)->format('Y-m-d') }}" class="rs-input" required>
                </div>
                <div>
                    <label for="mulai" class="rs-label">{{ __('Jam mulai jalan') }}</label>
                    <input type="time" name="mulai" id="mulai" value="{{ $input['start'] }}" class="rs-input" required>
                </div>
                <div>
                    <label for="tempo" class="rs-label">{{ __('Tempo') }}</label>
                    <select name="tempo" id="tempo" class="rs-input">
                        @foreach ($paces as $key => $label)
                        <option value="{{ $key }}" @selected($input['pace'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                </div>

                {{-- Optional: rests at the stops and the weight of the pack (TripPlanService::extras). --}}
                <fieldset id="plan-extras">
                    <legend class="font-semibold">{{ __('Berhenti di pos dan beban tas') }}</legend>
                    <p class="mt-1 text-sm rs-muted">{{ __('Boleh dikosongkan. Isi jumlah pos jalur ini kalau kamu tahu, dan berat tas yang kamu bawa.') }}</p>
                    <div class="mt-3 grid grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                        <div>
                            <label for="pos" class="rs-label">{{ __('Jumlah pos') }}</label>
                            <input type="number" name="pos" id="pos" inputmode="numeric" min="0" max="{{ \App\Services\TripPlanService::MAX_STOPS }}" value="{{ $extras['stops'] }}" class="rs-input">
                        </div>
                        <div>
                            <label for="istirahat" class="rs-label">{{ __('Istirahat per pos (menit)') }}</label>
                            <input type="number" name="istirahat" id="istirahat" inputmode="numeric" min="0" max="{{ \App\Services\TripPlanService::MAX_REST }}" value="{{ $extras['rest'] }}" class="rs-input">
                        </div>
                        <div>
                            <label for="beban" class="rs-label">{{ __('Berat tas (kg)') }}</label>
                            <input type="number" name="beban" id="beban" inputmode="numeric" min="0" max="{{ \App\Services\TripPlanService::MAX_LOAD }}" value="{{ $extras['load'] }}" class="rs-input">
                        </div>
                        <div>
                            <label for="berat" class="rs-label">{{ __('Berat badan (kg)') }}</label>
                            <input type="number" name="berat" id="berat" inputmode="numeric" min="{{ \App\Services\TripPlanService::MIN_WEIGHT }}" max="{{ \App\Services\TripPlanService::MAX_WEIGHT }}" value="{{ $extras['weight'] }}" class="rs-input">
                        </div>
                    </div>
                </fieldset>

                <button type="submit" class="rs-btn w-full sm:w-auto">{{ __('Hitung') }}</button>
            </form>
        </section>

        {{-- Schedule --}}
        <section id="jadwal" class="rs-card overflow-hidden" aria-labelledby="schedule-title">
            <div class="p-4 sm:p-6">
                <h2 id="schedule-title" class="rs-display uppercase text-2xl text-rs-z9 leading-none">{{ __('Jadwal') }}</h2>

                @if (! $schedule)
                <p class="mt-3 rs-muted">{{ __('Jalur ini belum punya perkiraan waktu, jadi jadwal belum bisa dihitung. Daftar bawaan dan cuaca di bawah tetap bisa dipakai.') }}</p>
                @else
                <ol class="mt-4 border-t rs-rule">
                    <li class="flex items-baseline gap-4 py-3 border-b rs-rule">
                        <span class="rs-display rs-num text-3xl text-rs-z9 w-24 shrink-0">{{ $clock($schedule['start']) }}</span>
                        <span>{{ __('Mulai jalan dari basecamp') }}</span>
                    </li>
                    {{-- Estimated stops: equal shares of the walking time, not the surveyed "pos". --}}
                    @foreach ($schedule['stops'] as $stop)
                    <li class="flex items-baseline gap-4 py-3 border-b rs-rule" data-stop="{{ $stop['n'] }}">
                        <span class="rs-display rs-num text-3xl text-rs-z9 w-24 shrink-0">{{ $clock($stop['arrive']) }}</span>
                        <span>
                            {{ __('Perkiraan tiba di pos :n', ['n' => $stop['n']]) }}@if ($schedule['rest_each'] > 0), {{ __('istirahat :m menit, lanjut jalan :t', ['m' => $schedule['rest_each'], 't' => $clock($stop['leave'])]) }}@endif
                            @if ($stop['km'] !== null)
                            <span class="rs-muted">({{ __('sekitar km :km, ketinggian :m m', ['km' => number_format($stop['km'], 1, $isEn ? '.' : ',', ''), 'm' => number_format($stop['elevation_m'], 0, ',', $isEn ? ',' : '.')]) }})</span>
                            @endif
                        </span>
                    </li>
                    @endforeach
                    <li class="flex items-baseline gap-4 py-3 border-b rs-rule">
                        <span class="rs-display rs-num text-3xl text-rs-z9 w-24 shrink-0">{{ $clock($schedule['top']) }}</span>
                        <span>{{ $returns ? __('Perkiraan tiba di puncak') : __('Perkiraan tiba di ujung jalur') }} <span class="rs-muted">({{ __('jalan :t', ['t' => $span($schedule['walk_minutes'])]) }}@if ($schedule['rest_minutes'] > 0), {{ __('istirahat :t', ['t' => $span($schedule['rest_minutes'])]) }}@endif)</span></span>
                    </li>
                    @if ($returns)
                    <li class="flex items-baseline gap-4 py-3 border-b rs-rule">
                        <span class="rs-display rs-num text-3xl text-rs-z9 w-24 shrink-0">{{ $clock($schedule['back']) }}</span>
                        <span>{{ __('Perkiraan tiba lagi di basecamp kalau langsung turun') }} <span class="rs-muted">({{ __('turun :t', ['t' => $span($schedule['down_minutes'])]) }})</span></span>
                    </li>
                    @endif
                    {{-- A limit, not a step: listed after the steps so the clock times do not look out of order. --}}
                    @if ($returns && $schedule['turn'])
                    <li id="jam-balik" class="flex items-baseline gap-4 py-3 border-b rs-rule bg-[#ecfdf5] -mx-4 sm:-mx-6 px-4 sm:px-6">
                        <span class="rs-display rs-num text-3xl text-rs-z9 w-24 shrink-0">{{ $clock($schedule['turn']) }}</span>
                        <span><strong>{{ __('Jam balik paling lambat.') }}</strong> {{ __('Di mana pun kamu berada pada jam ini, turun. Walau puncak sudah dekat.') }}</span>
                    </li>
                    @endif
                    @if ($schedule['sunset'])
                    <li class="flex items-baseline gap-4 py-3">
                        <span class="rs-display rs-num text-3xl text-rs-z9 w-24 shrink-0">{{ $clock($schedule['sunset']) }}</span>
                        <span>{{ __('Matahari terbenam') }} <span class="rs-muted">({{ __('terbit :t', ['t' => $clock($schedule['sunrise'])]) }})</span></span>
                    </li>
                    @endif
                </ol>
                @endif
            </div>

            @if ($schedule && $schedule['spare_minutes'] !== null)
                @if ($schedule['spare_minutes'] < 0)
                <div id="plan-status" data-state="late" class="border-t rs-rule bg-[#fef2f2] p-4 sm:px-6 flex gap-3 text-[#7f1d1d]" role="status">
                    <x-icon name="exclamation" class="w-5 h-5 mt-0.5 shrink-0" />
                    <p>
                        <strong>{{ __('Jam mulai ini terlalu siang.') }}</strong>
                        @if ($returns)
                        {{ __('Perkiraan tiba di puncak (:top) sudah lewat jam balik (:turn).', ['top' => $clock($schedule['top']), 'turn' => $clock($schedule['turn'])]) }}
                        @else
                        {{ __('Perkiraan tiba di ujung jalur (:top) terlalu dekat dengan matahari terbenam (:sunset).', ['top' => $clock($schedule['top']), 'sunset' => $clock($schedule['sunset'])]) }}
                        @endif
                        {{ __('Mulai paling lambat :t, pilih jalur yang lebih pendek, atau rencanakan bermalam.', ['t' => $clock($schedule['latest_start'])]) }}
                    </p>
                </div>
                @else
                <div id="plan-status" data-state="ok" class="border-t rs-rule bg-[#f6f5ef] p-4 sm:px-6" role="status">
                    <p>
                        @if ($returns)
                        {{ __('Dengan jam mulai ini kamu tiba di puncak :t sebelum jam balik.', ['t' => $span($schedule['spare_minutes'])]) }}
                        @else
                        {{ __('Dengan jam mulai ini kamu tiba di ujung jalur :t sebelum batas aman.', ['t' => $span($schedule['spare_minutes'])]) }}
                        @endif
                        {{ __('Paling lambat mulai pukul :t.', ['t' => $clock($schedule['latest_start'])]) }}
                    </p>
                </div>
                @endif
            @endif
            @if ($schedule && $schedule['load'] > 0)
            <div id="plan-load" class="border-t rs-rule p-4 sm:px-6">
                <p>
                    <strong>{{ __('Beban tas :kg kg.', ['kg' => $schedule['load']]) }}</strong>
                    {{ __('Itu :p% dari berat badanmu (:w kg), dan menambah waktu jalan naik sekitar :t.', ['p' => (int) round($schedule['load_share'] * 100), 'w' => $schedule['weight'], 't' => $span($schedule['load_minutes'])]) }}
                    @if ($schedule['load_share'] > \App\Services\TripPlanService::LOAD_SHARE_NOTE)
                    {{ __('Patokan umum pendaki: beban tas tidak lebih dari :p% berat badan. Kurangi bawaan atau bagi dengan teman serombongan.', ['p' => (int) round(\App\Services\TripPlanService::LOAD_SHARE_NOTE * 100)]) }}
                    @endif
                </p>
            </div>
            @endif
            @if ($schedule && $schedule['dark_start'])
            <div class="border-t rs-rule p-4 sm:px-6">
                <p>{{ __('Kamu mulai sebelum matahari terbit (:t). Nyalakan senter kepala dari awal.', ['t' => $clock($schedule['sunrise'])]) }}</p>
            </div>
            @endif
        </section>

        {{-- Forecast for the chosen day (Open-Meteo through routes.conditions, loaded after the page). --}}
        <section id="cuaca" class="rs-card p-4 sm:p-6" aria-labelledby="plan-weather-title" aria-live="polite"
                 @if ($inForecast) x-data="planWeather(@js(route('routes.conditions', $route)), @js($dateValue))" x-init="load()" @endif>
            <h2 id="plan-weather-title" class="rs-display uppercase text-2xl text-rs-z9 leading-none">{{ __('Cuaca hari itu') }}</h2>
            @if (! $inForecast)
            <p class="mt-3">{{ __('Prakiraan untuk tanggal ini belum ada. Prakiraan hanya menjangkau :n hari ke depan, jadi buka lagi halaman ini mendekati hari berangkat.', ['n' => \App\Services\RouteConditionsService::FORECAST_DAYS]) }}</p>
            @else
            <p class="mt-3 rs-muted" x-show="state === 'loading'">{{ __('Mengambil prakiraan...') }}</p>
            <p class="mt-3" x-show="state === 'none'" x-cloak>{{ __('Prakiraan untuk tanggal ini belum bisa diambil. Coba muat ulang, atau lihat kondisi terkini di halaman jalur.') }}</p>
            <dl class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-x-4 gap-y-4" x-show="state === 'ok'" x-cloak>
                <div class="col-span-2 sm:col-span-4">
                    <dt class="text-sm rs-muted">{{ __('Di puncak') }}</dt>
                    <dd class="rs-display text-3xl text-rs-z9 leading-tight" x-text="day.weather_text"></dd>
                </div>
                <div>
                    <dt class="text-sm rs-muted">{{ __('Suhu puncak') }}</dt>
                    <dd class="rs-num font-bold text-lg"><span x-text="range(day)"></span> °C</dd>
                </div>
                <div>
                    <dt class="text-sm rs-muted">{{ __('Suhu basecamp') }}</dt>
                    <dd class="rs-num font-bold text-lg"><span x-text="range(base)"></span> °C</dd>
                </div>
                <div>
                    <dt class="text-sm rs-muted">{{ __('Peluang hujan') }}</dt>
                    <dd class="rs-num font-bold text-lg"><span x-text="value(day.rain_probability)"></span>%</dd>
                </div>
                <div>
                    <dt class="text-sm rs-muted">{{ __('Angin tertinggi') }}</dt>
                    <dd class="rs-num font-bold text-lg"><span x-text="value(day.wind_speed_kmh)"></span> km/j</dd>
                </div>
            </dl>
            <p class="mt-4 text-sm rs-muted" x-show="state === 'ok'" x-cloak>{{ __('Sumber: Open-Meteo. Prakiraan bisa berubah, cek lagi sebelum berangkat.') }}</p>
            @endif
            <p class="mt-2"><a href="{{ route('routes.show', $route) }}#kondisi-terkini" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Lihat kondisi terkini per jam') }}</a></p>
        </section>

        {{-- Packing list. Ticks are kept on this device only (localStorage). --}}
        <section id="bawaan" class="rs-card p-4 sm:p-6" aria-labelledby="packing-title"
                 x-data="planPacking(@js('rs-plan-pack-' . $route->id))" x-init="restore()">
            <h2 id="packing-title" class="rs-display uppercase text-2xl text-rs-z9 leading-none">{{ __('Daftar bawaan') }}</h2>
            <p class="mt-2 rs-muted">{{ __('Centang yang sudah masuk tas. Centangnya tersimpan di perangkat ini saja.') }}</p>
            <ul class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-x-6">
                @foreach ($packing as $key => $label)
                <li>
                    <label class="flex items-start gap-3 min-h-[44px] py-2 cursor-pointer">
                        <input type="checkbox" class="rs-check mt-0.5" value="{{ $key }}" x-model="done" @change="save()">
                        <span>{{ $label }}</span>
                    </label>
                </li>
                @endforeach
            </ul>
        </section>

        {{-- Things to check before leaving, all from data the route already has. --}}
        <section id="sebelum-berangkat" class="rs-card p-4 sm:p-6" aria-labelledby="before-title">
            <h2 id="before-title" class="rs-display uppercase text-2xl text-rs-z9 leading-none">{{ __('Sebelum berangkat') }}</h2>
            <ul class="mt-3 divide-y divide-[color:var(--rs-line)]">
                <li class="py-3">
                    <p class="font-semibold">{{ __('Kondisi jalur dari pendaki lain') }}</p>
                    @if ($report)
                    <p class="mt-1">{{ $report->stateLabel() }}@if ($report->waterLabel()), {{ mb_strtolower($report->waterLabel()) }}@endif. <span class="rs-muted">{{ __('Laporan pendakian :date.', ['date' => $report->hiked_on->locale(app()->getLocale())->translatedFormat('j F Y')]) }}</span></p>
                    <p class="mt-1 rs-muted break-words">{{ $report->note }}</p>
                    @else
                    <p class="mt-1 rs-muted">{{ __('Belum ada laporan dalam :n hari terakhir. Tanyakan kondisi terbaru ke basecamp.', ['n' => \App\Models\TrailReport::FRESH_DAYS]) }}</p>
                    @endif
                    <a href="{{ route('routes.show', $route) }}#laporan-jalur" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Buka laporan jalur') }}</a>
                </li>
                @if ($route->basecamp_name || $route->entry_fee || $route->contact_phone)
                <li class="py-3">
                    <p class="font-semibold">{{ __('Basecamp') }}</p>
                    <p class="mt-1 break-words">
                        {{ collect([$route->basecamp_name, $route->entry_fee ? __('tiket masuk :fee', ['fee' => $route->entry_fee]) : null, $route->contact_phone ? __('kontak :phone', ['phone' => $route->contact_phone]) : null])->filter()->implode(', ') }}.
                    </p>
                    <p class="mt-1 text-sm rs-muted">{{ __('Harga dan aturan bisa berubah. Pastikan ke basecamp sebelum berangkat.') }}</p>
                </li>
                @endif
                @if ($version && ! $route->gpxDownloadBlocked())
                <li class="py-3">
                    <p class="font-semibold">{{ __('Simpan jalurnya di HP') }}</p>
                    <p class="mt-1 rs-muted">{{ __('Di gunung sinyal sering hilang. Unduh file GPX sekarang, selagi masih ada internet.') }}</p>
                    <a href="{{ route('routes.provenance.download-version', [$route, $version]) }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Unduh GPX') }}</a>
                    @guest<p class="text-sm rs-muted">{{ __('Perlu masuk atau daftar dulu untuk mengunduh GPX.') }}</p>@endguest
                </li>
                @elseif ($version)
                <li class="py-3">
                    <p class="font-semibold">{{ __('GPX tidak bisa diunduh') }}</p>
                    <p class="mt-1 rs-muted">{{ __('Jalur pendakian gunung ini saat ini masih ditutup dan dilarang dilalui, jadi file GPX-nya tidak kami bagikan.') }}</p>
                </li>
                @endif
                <li class="py-3">
                    <p class="font-semibold">{{ __('Biar keluarga bisa memantau') }}</p>
                    <p class="mt-1 rs-muted">{{ __('Aplikasi RuteStrip bisa membagikan posisimu lewat satu tautan. Keluarga membukanya di halaman Lacak pendaki.') }}</p>
                    <a href="{{ route('live.enter') }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Buka Lacak pendaki') }}</a>
                </li>
            </ul>
        </section>

        {{-- Keep the plan on the account (TripPlan). Guests sign in first and come back to this plan. --}}
        <section id="simpan" class="rs-card p-4 sm:p-6" aria-labelledby="save-title">
            <h2 id="save-title" class="rs-display uppercase text-2xl text-rs-z9 leading-none">{{ __('Simpan rencana') }}</h2>
            @if (session('plan_saved'))
            <p class="mt-3 font-semibold text-[#065f46]" role="status">{{ session('plan_saved') }}</p>
            @elseif (session('plan_full'))
            <p class="mt-3 font-semibold text-[#991b1b]" role="alert">{{ session('plan_full') }}</p>
            @endif
            @auth
                @if ($savedPlan)
                <p class="mt-2 rs-muted" data-plan-saved>{{ __('Rencana dengan isian ini sudah ada di dashboard akunmu.') }}</p>
                <a href="{{ route('user.dashboard') }}#rencana-tersimpan" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Lihat rencana tersimpan') }}</a>
                @else
                <p class="mt-2 rs-muted">{{ __('Simpan isian rencana ini ke akunmu, lalu buka lagi kapan saja dari dashboard.') }}</p>
                <form method="POST" action="{{ route('routes.plan.store', $route) }}" class="mt-3">
                    @csrf
                    @foreach ($planQuery as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <button type="submit" class="rs-btn w-full sm:w-auto">{{ __('Simpan ke akunku') }}</button>
                </form>
                @endif
            @else
            <p class="mt-2 rs-muted">{{ __('Masuk dulu untuk menyimpan rencana ini ke akunmu. Setelah masuk kamu kembali ke rencana yang sama.') }}</p>
            <a href="{{ route('routes.plan.login', [$route] + $planQuery) }}" rel="nofollow" class="rs-btn mt-3 w-full sm:w-auto">{{ __('Masuk untuk menyimpan') }}</a>
            @endauth
        </section>

        {{-- Share: the plan is the address of this page. --}}
        <section id="bagikan" class="rs-card p-4 sm:p-6" aria-labelledby="share-title" x-data="planShare(@js($shareText))">
            <h2 id="share-title" class="rs-display uppercase text-2xl text-rs-z9 leading-none">{{ __('Kirim ke orang rumah') }}</h2>
            <p class="mt-2 rs-muted">{{ __('Kalau kamu belum memberi kabar sampai jam tiba di basecamp, mereka tahu kapan harus mulai mencari tahu.') }}</p>
            <pre id="share-text" class="mt-3 p-3 rounded-lg bg-[#f6f5ef] text-sm whitespace-pre-wrap break-words font-sans">{{ $shareText }}</pre>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener" class="rs-sign w-full sm:w-auto">{{ __('Kirim lewat WhatsApp') }}</a>
                <button type="button" class="rs-btn w-full sm:w-auto" @click="copy()">
                    <span x-show="!copied">{{ __('Salin teks') }}</span>
                    <span x-show="copied" x-cloak>{{ __('Tersalin') }}</span>
                </button>
            </div>
            <p class="mt-2 text-sm text-[#991b1b]" x-show="failed" x-cloak role="alert">{{ __('Tidak bisa menyalin otomatis. Pilih teks di atas lalu salin sendiri.') }}</p>
        </section>

        @if ($schedule)
        <section class="p-1" aria-labelledby="rules-title">
            <h2 id="rules-title" class="font-semibold">{{ __('Cara jadwal ini dihitung') }}</h2>
            <ul class="mt-2 space-y-1 text-sm rs-muted list-disc pl-5">
                <li>{{ __('Waktu naik memakai rumus Naismith dari jarak dan tanjakan jalur, lalu ditambah sesuai tempo yang kamu pilih.') }}</li>
                @if ($returns)
                <li>{{ __('Waktu turun dihitung dua pertiga waktu naik. Ini patokan kasar, bukan hasil ukur.') }}</li>
                <li>{{ __('Jam balik diatur supaya kamu tiba di basecamp :n menit sebelum matahari terbenam.', ['n' => \App\Services\TripPlanService::BUFFER_MINUTES]) }}</li>
                @else
                <li>{{ __('Jalur ini tidak berakhir di puncak, jadi waktu jalan dihitung sekali jalan sampai ujung jalur, dengan batas aman :n menit sebelum matahari terbenam.', ['n' => \App\Services\TripPlanService::BUFFER_MINUTES]) }}</li>
                @endif
                <li>{{ __('Jam matahari dihitung dari tanggal dan lokasi basecamp. Di lereng yang tertutup punggungan, gelap datang lebih cepat.') }}</li>
                @if ($schedule['stops'])
                <li>{{ __('Letak pos resmi belum ada di data jalur. Waktu jalan naik dibagi rata menurut jumlah pos yang kamu isi, jadi jam tiba di pos yang sebenarnya bisa berbeda.') }}</li>
                <li>{{ __('Istirahat di pos hanya dihitung saat naik. Waktu turun tetap dua pertiga waktu jalan naik.') }}</li>
                @endif
                @if ($schedule['load'] > 0)
                <li>{{ __('Pengaruh beban dihitung dengan persamaan Pandolf (1977): tenaga yang sama dengan jalan tanpa beban, tetapi kecepatan turun karena berat tas.') }}</li>
                @endif
                <li>{{ __('Semua jam adalah perkiraan dalam WIB. Kondisi badan, cuaca, dan beban bisa mengubahnya.') }}</li>
            </ul>
        </section>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Forecast of one day out of the conditions payload (days.summit / days.basecamp).
    function planWeather(url, date) {
        return {
            state: 'loading', day: {}, base: {},
            async load() {
                try {
                    const res = await fetch(url, { headers: { Accept: 'application/json' } });
                    const days = res.ok ? ((await res.json()).weather || {}).days : null;
                    const day = days && (days.summit || []).find(d => d.date === date);
                    if (!day) { this.state = 'none'; return; }
                    this.day = day;
                    this.base = (days.basecamp || []).find(d => d.date === date) || {};
                    this.state = 'ok';
                } catch (e) { this.state = 'none'; }
            },
            value(v) { return v === null || v === undefined ? '-' : Math.round(v); },
            range(d) { return this.value(d.temperature_min_c) + ' / ' + this.value(d.temperature_max_c); },
        };
    }
    function planPacking(key) {
        return {
            done: [],
            restore() { try { this.done = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) { this.done = []; } },
            save() { try { localStorage.setItem(key, JSON.stringify(this.done)); } catch (e) {} },
        };
    }
    function planShare(text) {
        return {
            copied: false, failed: false,
            async copy() {
                try { await navigator.clipboard.writeText(text); this.copied = true; this.failed = false; setTimeout(() => this.copied = false, 2500); }
                catch (e) { this.failed = true; }
            },
        };
    }
</script>
@endpush
