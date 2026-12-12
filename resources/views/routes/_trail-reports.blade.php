{{-- Trail condition reports from hikers (TrailReport): the recent approved ones, and the form. --}}
@php
    $fresh = \App\Models\TrailReport::FRESH_DAYS;
    $trailReports = \App\Models\TrailReport::current()->with('user:id,name')->where('hiking_route_id', $route->id)->orderByDesc('hiked_on')->orderByDesc('id')->limit(5)->get();
    $myReport = auth()->check()
        ? \App\Models\TrailReport::where('hiking_route_id', $route->id)->where('user_id', auth()->id())->where('status', '!=', \App\Models\TrailReport::APPROVED)->latest('id')->first()
        : null;
    $stateClass = ['open' => 'bg-[#d1fae5] text-[#064e3b]', 'caution' => 'bg-[#fef3c7] text-[#78350f]', 'closed' => 'bg-[#fee2e2] text-[#7f1d1d]'];
    $reportErrors = $errors->getBag('trailReport');
@endphp
<section id="laporan-jalur" class="rs-card overflow-hidden scroll-mt-24" aria-labelledby="trail-reports-title">
    <div class="px-4 sm:px-5 py-3 border-b border-rs-line">
        <h2 id="trail-reports-title" class="rs-display uppercase text-2xl text-rs-z9 leading-none">{{ __('Laporan Kondisi Jalur') }}</h2>
        <p class="mt-1 text-sm text-rs-muted">{{ __('Dari pendaki yang baru lewat, :days hari terakhir. Bukan info resmi pengelola.', ['days' => $fresh]) }}</p>
    </div>

    <div class="p-4 sm:p-5">
        @if(session('error'))
        <p class="mb-4 rounded-lg bg-[#fee2e2] text-[#7f1d1d] px-4 py-3 text-sm font-medium" role="alert">{{ session('error') }}</p>
        @endif

        @if($trailReports->isNotEmpty())
        <ul class="space-y-3">
            @foreach($trailReports as $report)
            <li class="rounded-lg bg-rs-paper p-4">
                <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="inline-flex items-center rounded px-2 py-0.5 text-sm font-bold {{ $stateClass[$report->state] ?? $stateClass['caution'] }}">{{ $report->stateLabel() }}</span>
                    @if($report->waterLabel())
                    <span class="rs-chip rs-chip-plain">{{ $report->waterLabel() }}</span>
                    @endif
                </p>
                <p class="mt-2 text-rs-ink text-sm break-words leading-relaxed">{{ $report->note }}</p>
                <p class="mt-2 text-xs text-rs-muted">
                    {{ __('Mendaki :date', ['date' => $report->hiked_on->translatedFormat('j F Y')]) }} ·
                    @if($report->user)<a href="{{ route('profiles.show', $report->user->id) }}" class="font-semibold underline underline-offset-2">{{ $report->user->name }}</a>@else{{ __('Anonim') }}@endif
                </p>
            </li>
            @endforeach
        </ul>
        @else
        <p class="text-rs-muted text-sm">{{ __('Belum ada laporan dalam :days hari terakhir.', ['days' => $fresh]) }}</p>
        @endif

        @if($myReport)
        <p class="mt-4 rounded-lg bg-rs-mist px-4 py-3 text-sm text-rs-ink">
            @if($myReport->status === \App\Models\TrailReport::PENDING)
            {{ __('Laporanmu untuk jalur ini menunggu tinjauan admin.') }}
            @else
            <span class="font-semibold">{{ __('Laporan terakhirmu tidak ditampilkan.') }}</span> {{ $myReport->review_note }}
            @endif
        </p>
        @endif

        @auth
        @unless($myReport && $myReport->status === \App\Models\TrailReport::PENDING)
        <details class="mt-4 pt-4 border-t border-rs-line" @if($reportErrors->any()) open @endif>
            <summary class="cursor-pointer inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Baru lewat jalur ini? Tulis laporan') }}</summary>
            <form action="{{ route('routes.trail-reports.store', $route) }}" method="POST" class="mt-3 space-y-4">
                @csrf
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="report-date" class="rs-label">{{ __('Tanggal pendakian') }}</label>
                        <input id="report-date" type="date" name="hiked_on" required value="{{ old('hiked_on') }}" min="{{ now()->subDays($fresh)->toDateString() }}" max="{{ now()->toDateString() }}" class="rs-input w-full">
                        @if($reportErrors->has('hiked_on'))<p class="rs-error mt-1">{{ $reportErrors->first('hiked_on') }}</p>@endif
                    </div>
                    <div>
                        <label for="report-water" class="rs-label">{{ __('Sumber air') }}</label>
                        <select id="report-water" name="water" class="rs-input w-full">
                            <option value="">{{ __('Tidak tahu atau tidak ada di jalur ini') }}</option>
                            <option value="available" @selected(old('water') === 'available')>{{ __('Ada airnya') }}</option>
                            <option value="dry" @selected(old('water') === 'dry')>{{ __('Kering') }}</option>
                        </select>
                    </div>
                </div>
                <fieldset>
                    <legend class="rs-label">{{ __('Kondisi jalur') }}</legend>
                    <div class="mt-1 grid sm:grid-cols-3 gap-2">
                        @foreach(['open' => __('Bisa dilalui'), 'caution' => __('Perlu hati-hati'), 'closed' => __('Tidak bisa dilalui')] as $value => $label)
                        <label class="flex items-center gap-2 min-h-[48px] rounded-lg border border-rs-line px-3 cursor-pointer has-[:checked]:border-rs-z7 has-[:checked]:bg-rs-mist">
                            <input type="radio" name="state" value="{{ $value }}" required @checked(old('state') === $value) class="accent-[#047857] w-5 h-5">
                            <span class="font-semibold text-rs-ink text-sm">{{ $label }}</span>
                        </label>
                        @endforeach
                    </div>
                    @if($reportErrors->has('state'))<p class="rs-error mt-1">{{ $reportErrors->first('state') }}</p>@endif
                </fieldset>
                <div>
                    <label for="report-note" class="rs-label">{{ __('Apa yang kamu temui') }}</label>
                    <textarea id="report-note" name="note" rows="3" required minlength="20" maxlength="600" class="rs-input w-full" aria-describedby="report-note-hint">{{ old('note') }}</textarea>
                    <p id="report-note-hint" class="rs-hint mt-1">{{ __('Misalnya pohon tumbang, longsor, jalur licin, pos yang tutup, dan di sekitar pos mana. Maksimal 600 huruf.') }}</p>
                    @if($reportErrors->has('note'))<p class="rs-error mt-1">{{ $reportErrors->first('note') }}</p>@endif
                </div>
                <button type="submit" class="rs-btn w-full sm:w-auto">{{ __('Kirim laporan') }}</button>
            </form>
        </details>
        @endunless
        @else
        <p class="mt-4 pt-4 border-t border-rs-line text-sm text-rs-muted">
            <a href="{{ route('routes.review.login', $route) }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Masuk untuk menulis laporan kondisi jalur') }}</a>
        </p>
        @endauth
    </div>
</section>
