@extends('layouts.app')

@section('title', __('Uji kegunaan prototipe'))

@php
    $scale = [
        1 => __('Sangat tidak setuju'),
        2 => __('Tidak setuju'),
        3 => __('Netral'),
        4 => __('Setuju'),
        5 => __('Sangat setuju'),
    ];
    $results = [
        'berhasil' => __('Berhasil sendiri'),
        'dibantu' => __('Berhasil dengan bantuan'),
        'gagal' => __('Tidak berhasil'),
    ];
    $pick = 'relative flex items-center justify-center text-center min-h-[52px] px-2 rounded-lg border-2 border-[#dcd8c9] bg-white cursor-pointer select-none hover:border-[#7c8c84]
             has-[:checked]:border-[#047857] has-[:checked]:bg-[#047857] has-[:checked]:text-white
             has-[:focus-visible]:outline has-[:focus-visible]:outline-[3px] has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-[#053b30]';
@endphp

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'eyebrow' => __('Uji kegunaan prototipe aplikasi'),
        'title' => __('Coba enam tugas di prototipe RuteStrip.'),
        'lead' => __('Kira-kira 20 sampai 30 menit. Yang diuji adalah desainnya, bukan kamu. Kalau ada yang membingungkan, tulis apa adanya. Jawabanmu dipakai untuk memperbaiki desain RuteStrip.'),
        'width' => 'max-w-3xl',
        'seed' => 127,
    ])

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-10">
        <form action="{{ route('usability.store') }}" method="POST" class="space-y-6">
            @csrf

            <section class="rs-card p-5 sm:p-7 grid grid-cols-1 sm:grid-cols-2 gap-5" aria-labelledby="who-title">
                <h2 id="who-title" class="sm:col-span-2 font-semibold">{{ __('Tentang kamu') }}</h2>
                <div class="min-w-0">
                    <label for="respondent_name" class="rs-label">{{ __('Nama') }}</label>
                    <input id="respondent_name" name="respondent_name" value="{{ old('respondent_name') }}" maxlength="255" autocomplete="name" required class="rs-input">
                    @error('respondent_name')<p class="rs-error"><span>{{ __('Isi namamu dulu.') }}</span></p>@enderror
                </div>
                <div class="min-w-0">
                    <label for="age" class="rs-label">{{ __('Usia') }} <span class="font-normal rs-muted">({{ __('opsional') }})</span></label>
                    <input id="age" name="age" type="number" inputmode="numeric" min="10" max="99" value="{{ old('age') }}" class="rs-input">
                </div>
                <fieldset class="sm:col-span-2 min-w-0">
                    <legend class="rs-label">{{ __('Pengalaman mendaki') }}</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="{{ $pick }}">
                            <input type="radio" name="experience" value="pemula" class="sr-only" @checked(old('experience') === 'pemula') required>
                            <span class="font-semibold">{{ __('Pemula') }}</span>
                        </label>
                        <label class="{{ $pick }}">
                            <input type="radio" name="experience" value="rutin" class="sr-only" @checked(old('experience') === 'rutin') required>
                            <span class="font-semibold">{{ __('Sudah rutin mendaki') }}</span>
                        </label>
                    </div>
                    @error('experience')<p class="rs-error"><span>{{ __('Pilih salah satu.') }}</span></p>@enderror
                </fieldset>
                <label class="sm:col-span-2 flex items-start gap-3 min-h-[44px] cursor-pointer">
                    <input type="checkbox" name="name_consent" value="1" class="mt-1 w-5 h-5 shrink-0 accent-[#047857]" @checked(old('name_consent'))>
                    <span>{{ __('Namaku boleh dicantumkan di laporan hasil uji. Kalau tidak dicentang, namamu diganti kode peserta.') }}</span>
                </label>
            </section>

            <section aria-labelledby="tasks-title">
                <h2 id="tasks-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Enam tugas') }}</h2>
                <p class="mt-2 text-sm rs-muted">{{ __('Tekan Buka prototipe, kerjakan tugasnya di tab baru, lalu kembali ke sini dan pilih hasilnya. Waktu dihitung sejak tombol ditekan sampai hasil dipilih.') }}</p>

                <div class="mt-4 space-y-4">
                    @foreach($tasks as $key => $task)
                    @php $n = $loop->iteration; $invalid = $errors->has("tasks.$key.result"); @endphp
                    <fieldset class="rs-card p-4 sm:p-6 min-w-0" data-task @if($invalid) style="border-color:#b91c1c" @endif>
                        <legend class="sr-only">{{ __('Tugas') }} {{ $n }}</legend>
                        <p class="flex gap-3 font-semibold leading-snug">
                            <span class="rs-display rs-num text-2xl leading-none text-[#047857] w-7 shrink-0" aria-hidden="true">{{ $n }}</span>
                            <span class="min-w-0">{{ __($task['text']) }}</span>
                        </p>
                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <a href="{{ $task['url'] }}" target="_blank" rel="noopener" data-start
                               class="rs-sign inline-flex items-center justify-center min-h-[44px] rounded-lg px-4 text-sm font-bold">{{ __('Buka prototipe') }}</a>
                            <span class="text-sm rs-muted rs-num" data-clock aria-live="off"></span>
                        </div>
                        <input type="hidden" name="tasks[{{ $key }}][seconds]" value="{{ old("tasks.$key.seconds") }}" data-seconds>
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-3">
                            @foreach($results as $value => $label)
                            <label class="{{ $pick }}">
                                <input type="radio" name="tasks[{{ $key }}][result]" value="{{ $value }}" class="sr-only" @checked(old("tasks.$key.result") === $value) required>
                                <span class="font-semibold text-sm">{{ $label }}</span>
                            </label>
                            @endforeach
                        </div>
                        @if($invalid)
                        <p class="rs-error"><span>{{ __('Pilih hasil untuk tugas ini.') }}</span></p>
                        @endif
                        <label for="note-{{ $key }}" class="rs-label mt-4">{{ __('Bagian mana yang membingungkan?') }} <span class="font-normal rs-muted">({{ __('opsional') }})</span></label>
                        <textarea id="note-{{ $key }}" name="tasks[{{ $key }}][note]" rows="2" maxlength="1000" class="rs-input">{{ old("tasks.$key.note") }}</textarea>
                    </fieldset>
                    @endforeach
                </div>
            </section>

            <section class="rs-card p-5 sm:p-7">
                <label for="offline_answer" class="rs-label">{{ __('Menurutmu, apa saja yang tetap bisa dipakai saat tidak ada sinyal?') }}</label>
                <textarea id="offline_answer" name="offline_answer" rows="3" maxlength="2000" class="rs-input">{{ old('offline_answer') }}</textarea>
            </section>

            <section aria-labelledby="statements-title">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <h2 id="statements-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Sepuluh pernyataan') }}</h2>
                    <p class="text-sm rs-muted">{{ __('1 = sangat tidak setuju, 5 = sangat setuju') }}</p>
                </div>
                <p class="mt-2 text-sm rs-muted">{{ __('Yang dimaksud sistem ini adalah prototipe RuteStrip yang baru kamu coba.') }}</p>

                <div class="mt-4 space-y-4">
                    @foreach($statements as $number => $statement)
                    @php $invalid = $errors->has('q' . $number); @endphp
                    <fieldset class="rs-card p-4 sm:p-6 min-w-0" @if($invalid) style="border-color:#b91c1c" @endif>
                        <legend class="sr-only">{{ $number }}. {{ __($statement) }}</legend>
                        <p class="flex gap-3 font-semibold leading-snug" aria-hidden="true">
                            <span class="rs-display rs-num text-2xl leading-none text-[#047857] w-7 shrink-0">{{ $number }}</span>
                            <span class="min-w-0">{{ __($statement) }}</span>
                        </p>
                        <div class="mt-4 grid grid-cols-5 gap-1.5 sm:gap-3">
                            @foreach($scale as $score => $label)
                            <label class="{{ $pick }}">
                                <input type="radio" name="q{{ $number }}" value="{{ $score }}" class="sr-only" @checked((int) old('q' . $number) === $score) required>
                                <span class="rs-display rs-num text-2xl leading-none">{{ $score }}</span>
                                <span class="sr-only">{{ $label }}</span>
                            </label>
                            @endforeach
                        </div>
                        <div class="mt-1.5 flex justify-between gap-4 text-xs rs-muted" aria-hidden="true">
                            <span>{{ $scale[1] }}</span><span class="text-right">{{ $scale[5] }}</span>
                        </div>
                        @if($invalid)
                        <p class="rs-error"><span>{{ __('Pilih salah satu angka untuk pernyataan ini.') }}</span></p>
                        @endif
                    </fieldset>
                    @endforeach
                </div>
            </section>

            <section class="rs-card p-5 sm:p-7">
                <label for="notes" class="rs-label">{{ __('Ada masukan lain?') }} <span class="font-normal rs-muted">({{ __('opsional') }})</span></label>
                <textarea id="notes" name="notes" rows="4" maxlength="2000" class="rs-input">{{ old('notes') }}</textarea>
            </section>

            <button type="submit" class="rs-sign w-full sm:w-auto text-base">{{ __('Kirim jawaban') }}</button>
        </form>
    </div>
</div>

<script>
    // Time per task: starts when the prototype is opened, stops when a result is picked.
    document.querySelectorAll('[data-task]').forEach(function (box) {
        var started = null, timer = null;
        var clock = box.querySelector('[data-clock]'), field = box.querySelector('[data-seconds]');
        var show = function (s) { clock.textContent = Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); };
        if (field.value !== '') show(parseInt(field.value, 10));
        box.querySelector('[data-start]').addEventListener('click', function () {
            started = Date.now();
            clearInterval(timer);
            timer = setInterval(function () { show(Math.round((Date.now() - started) / 1000)); }, 1000);
        });
        box.querySelectorAll('input[type=radio]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (started === null) return;
                clearInterval(timer);
                var s = Math.min(3600, Math.round((Date.now() - started) / 1000));
                field.value = s;
                show(s);
                started = null;
            });
        });
    });
</script>
@endsection
