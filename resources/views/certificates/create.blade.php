@extends('layouts.app')

@section('title', __('Ajukan sertifikat pendakian'))
@section('robots', 'noindex, follow')
@section('meta_description', __('Sertifikat pendakian RuteStrip: kirim foto dirimu di gunung, admin meninjau, lalu sertifikat terbit dengan kode yang bisa dicek siapa pun.'))

@php
    $statusTone = [
        \App\Models\Certificate::PENDING  => 'bg-[#fef3c7] text-[#78350f]',
        \App\Models\Certificate::APPROVED => 'bg-[#d1fae5] text-[#053b30]',
        \App\Models\Certificate::REJECTED => 'bg-[#fee2e2] text-[#7f1d1d]',
    ];
@endphp

@section('content')
@include('partials.rs-kit')
<div class="rs-app">
    @include('partials.rs-head', [
        'eyebrow' => __('RuteStrip'),
        'title' => __('Ajukan sertifikat'),
        'lead' => __('Kenang-kenangan untuk pendakian yang sudah kamu selesaikan. Terbit setelah admin meninjau fotomu di gunung itu.'),
        'seed' => 67,
        'width' => 'max-w-4xl',
    ])

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-10">
        <section aria-labelledby="how-title">
            <h2 id="how-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Caranya') }}</h2>
            <ol class="mt-3 space-y-2 text-rs-ink leading-relaxed list-decimal pl-5">
                <li>{{ __('Pilih jalur yang kamu daki dan isi tanggalnya.') }}</li>
                <li>{{ __('Unggah satu foto yang memperlihatkan dirimu di gunung itu, misalnya di puncak, di plang pos, atau di jalur.') }}</li>
                <li>{{ __('Admin meninjau fotonya. Kalau sesuai, sertifikat terbit dengan kode dan tautan yang bisa dicek siapa pun.') }}</li>
            </ol>
            <p class="mt-3 text-sm text-rs-muted leading-relaxed">{{ __('Sertifikat ini kenang-kenangan dari RuteStrip, bukan dokumen resmi pengelola gunung dan bukan pengganti tiket atau izin pendakian.') }}</p>
        </section>

        @guest
        <section class="rs-card p-5 sm:p-7" aria-labelledby="login-title">
            <h2 id="login-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Ajukan sertifikat') }}</h2>
            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Masuk dulu dengan akun RuteStrip-mu. Akunnya sama dengan di situs, AI Chat, dan aplikasi Android.') }}</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('login') }}" class="rs-btn w-full sm:w-auto">{{ __('Masuk') }}</a>
                <a href="{{ route('register') }}" class="rs-btn-ghost w-full sm:w-auto">{{ __('Daftar akun') }}</a>
            </div>
        </section>
        @else
        @if($mine->isNotEmpty())
        <section aria-labelledby="mine-title">
            <h2 id="mine-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Sertifikatku') }}</h2>
            <ul class="mt-4 space-y-3">
                @foreach($mine as $c)
                <li class="rs-card p-4 sm:p-5">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <h3 class="font-bold text-rs-ink [overflow-wrap:anywhere]">{{ $c->route_name }}</h3>
                        <span class="inline-flex items-center rounded px-2 py-0.5 text-sm font-semibold {{ $statusTone[$c->status] ?? '' }}">{{ $c->statusLabel() }}</span>
                    </div>
                    <p class="mt-1 text-sm text-rs-muted">{{ $c->hiker_name }} · {{ $c->hiked_on->translatedFormat('j F Y') }} · <span class="rs-num">{{ $c->code }}</span></p>
                    @if($c->status === \App\Models\Certificate::REJECTED && $c->review_note)
                    <p class="mt-2 text-rs-ink"><span class="text-rs-muted">{{ __('Catatan admin') }}:</span> {{ $c->review_note }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2">
                        <a href="{{ route('certificates.show', $c) }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ $c->isApproved() ? __('Buka sertifikat') : __('Lihat pengajuan') }}</a>
                        <form method="POST" action="{{ route('certificates.destroy', $c) }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('Hapus sertifikat :code beserta fotonya?', ['code' => $c->code]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center min-h-[44px] font-semibold text-[#991b1b] underline underline-offset-4">{{ __('Hapus') }}</button>
                        </form>
                    </div>
                </li>
                @endforeach
            </ul>
        </section>
        @endif

        @if($hiking && $hiking['stats']['certificates'] > 0)
        <section aria-labelledby="badges-title">
            <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
                <h2 id="badges-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Badge pendakian') }}</h2>
                <a href="{{ route('profiles.show', $user->id) }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Lihat di profilku') }}</a>
            </div>
            <p class="mt-2 text-sm text-rs-muted leading-relaxed">{{ __('Badge dihitung dari sertifikat yang sudah terbit dan tampil di profilmu. Ketinggian dan tanjakan hanya dihitung dari jalur di daftar RuteStrip.') }}</p>
            <div class="mt-4">@include('certificates._title', ['title' => $hiking['title'], 'own' => true])</div>
            <div class="mt-4">@include('certificates._badges', ['badges' => $hiking['badges'], 'locked' => true])</div>
        </section>
        @endif

        <section class="rs-card p-5 sm:p-7" aria-labelledby="form-title">
            <h2 id="form-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Ajukan sertifikat') }}</h2>

            <form method="POST" action="{{ route('certificates.store') }}" enctype="multipart/form-data" class="mt-5 space-y-5">
                @csrf

                <div x-data="{ route: @js((string) old('hiking_route_id', '')) }" class="space-y-5">
                    <div>
                        <label for="hiking_route_id" class="rs-label">{{ __('Jalur yang kamu daki') }}</label>
                        <select name="hiking_route_id" id="hiking_route_id" required x-model="route" class="rs-input" aria-describedby="route-hint @error('hiking_route_id') route-error @enderror" @error('hiking_route_id') aria-invalid="true" @enderror>
                            <option value="">{{ __('Pilih jalur') }}</option>
                            <option value="custom" @selected(old('hiking_route_id') === 'custom')>{{ __('Jalur lain, tulis sendiri') }}</option>
                            @foreach($routes as $r)
                            <option value="{{ $r->id }}" @selected((string) old('hiking_route_id') === (string) $r->id)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                        <p id="route-hint" class="rs-hint">{{ __('Jalurnya tidak ada di daftar? Pilih "Jalur lain, tulis sendiri" lalu isi nama gunung dan jalurnya.') }}</p>
                        @error('hiking_route_id')
                            <p id="route-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                        @enderror
                    </div>

                    <div x-show="route === 'custom'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="min-w-0">
                            <label for="mountain_name" class="rs-label">{{ __('Nama gunung') }}</label>
                            <input type="text" name="mountain_name" id="mountain_name" value="{{ old('mountain_name') }}" maxlength="80" x-bind:required="route === 'custom'" x-bind:disabled="route !== 'custom'"
                                   class="rs-input" aria-describedby="mountain-hint @error('mountain_name') mountain-error @enderror" @error('mountain_name') aria-invalid="true" @enderror>
                            <p id="mountain-hint" class="rs-hint">{{ __('Contoh: Gunung Rinjani') }}</p>
                            @error('mountain_name')
                                <p id="mountain-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                        <div class="min-w-0">
                            <label for="trail_name" class="rs-label">{{ __('Nama jalur') }} <span class="font-normal text-rs-muted">({{ __('boleh kosong') }})</span></label>
                            <input type="text" name="trail_name" id="trail_name" value="{{ old('trail_name') }}" maxlength="80" x-bind:disabled="route !== 'custom'"
                                   class="rs-input" aria-describedby="trail-hint @error('trail_name') trail-error @enderror" @error('trail_name') aria-invalid="true" @enderror>
                            <p id="trail-hint" class="rs-hint">{{ __('Contoh: Sembalun. Di sertifikat ditulis "Gunung Rinjani via Sembalun".') }}</p>
                            @error('trail_name')
                                <p id="trail-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div class="min-w-0">
                        <label for="hiker_name" class="rs-label">{{ __('Nama di sertifikat') }}</label>
                        <input type="text" name="hiker_name" id="hiker_name" value="{{ old('hiker_name', $user->name) }}" required maxlength="80" autocomplete="name"
                               class="rs-input" @error('hiker_name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        @error('hiker_name')
                            <p id="name-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                        @enderror
                    </div>
                    <div class="min-w-0">
                        <label for="hiked_on" class="rs-label">{{ __('Tanggal pendakian') }}</label>
                        <input type="date" name="hiked_on" id="hiked_on" value="{{ old('hiked_on') }}" required max="{{ now()->toDateString() }}"
                               class="rs-input" @error('hiked_on') aria-invalid="true" aria-describedby="date-error" @enderror>
                        @error('hiked_on')
                            <p id="date-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                        @enderror
                    </div>
                </div>

                <fieldset class="border-t border-rs-line pt-5">
                    <legend class="rs-display uppercase text-2xl text-rs-z9 leading-none pr-3">{{ __('Isi tambahan di sertifikat') }}</legend>
                    <p class="mt-2 text-sm text-rs-muted leading-relaxed">{{ __('Semua boleh dikosongkan. Yang diisi ikut tampil di sertifikat dan ditinjau admin.') }}</p>
                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="min-w-0">
                            <label for="summit_elevation_m" class="rs-label">{{ __('Ketinggian puncak (mdpl)') }}</label>
                            <input type="number" name="summit_elevation_m" id="summit_elevation_m" value="{{ old('summit_elevation_m') }}" min="1" max="8849" step="1" inputmode="numeric"
                                   class="rs-input rs-num" aria-describedby="elevation-hint @error('summit_elevation_m') elevation-error @enderror" @error('summit_elevation_m') aria-invalid="true" @enderror>
                            <p id="elevation-hint" class="rs-hint">{{ __('Angka saja, misalnya 3145.') }}</p>
                            @error('summit_elevation_m')
                                <p id="elevation-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                        <div class="min-w-0">
                            <label for="team_name" class="rs-label">{{ __('Rombongan atau komunitas') }}</label>
                            <input type="text" name="team_name" id="team_name" value="{{ old('team_name') }}" maxlength="60"
                                   class="rs-input" aria-describedby="team-hint @error('team_name') team-error @enderror" @error('team_name') aria-invalid="true" @enderror>
                            <p id="team-hint" class="rs-hint">{{ __('Ditulis "bersama ..." di sertifikat.') }}</p>
                            @error('team_name')
                                <p id="team-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </div>
                    <div class="mt-5" x-data="{ quote: @js((string) old('quote', '')) }">
                        <label for="quote" class="rs-label">{{ __('Kutipan atau kesan pendakian') }}</label>
                        <textarea name="quote" id="quote" rows="2" maxlength="160" x-model="quote"
                                  class="rs-input" aria-describedby="quote-hint @error('quote') quote-error @enderror" @error('quote') aria-invalid="true" @enderror>{{ old('quote') }}</textarea>
                        <p id="quote-hint" class="rs-hint">{{ __('Satu atau dua kalimat, maksimal 160 karakter.') }} <span class="rs-num" x-text="quote.length + '/160'" aria-hidden="true"></span></p>
                        @error('quote')
                            <p id="quote-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                        @enderror
                    </div>
                </fieldset>

                <div>
                    <label for="photo" class="rs-label">{{ __('Foto dirimu di gunung itu') }}</label>
                    <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" required
                           aria-describedby="photo-hint @error('photo') photo-error @enderror"
                           class="rs-input py-2 file:mr-3 file:rounded file:border-0 file:bg-[#ecfdf5] file:px-3 file:py-2 file:font-semibold file:text-[#053b30]" @error('photo') aria-invalid="true" @enderror>
                    <p id="photo-hint" class="rs-hint">{{ __('JPG, PNG, atau WebP, maks. :mb MB. Foto asli dari kamera lebih mudah ditinjau karena menyimpan lokasi dan waktu pengambilan. Foto yang dikirim lewat aplikasi obrolan biasanya kehilangan keduanya.', ['mb' => \App\Services\SocialService::PHOTO_MAX_KB / 1024]) }}</p>
                    @error('photo')
                        <p id="photo-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                    @enderror
                </div>

                <label class="flex items-start gap-3 min-h-[44px] cursor-pointer">
                    <input type="checkbox" name="photo_public" value="1" class="rs-check mt-1" @checked(old('photo_public', '1'))>
                    <span>{{ __('Tampilkan foto ini di halaman sertifikat. Kalau tidak dicentang, foto hanya dilihat admin.') }}</span>
                </label>

                <div>
                    <label class="flex items-start gap-3 min-h-[44px] cursor-pointer">
                        <input type="checkbox" name="statement" value="1" required class="rs-check mt-1" @error('statement') aria-invalid="true" aria-describedby="statement-error" @enderror>
                        <span>{{ __('Foto ini memang foto saya di jalur tersebut, dan tanggalnya benar.') }}</span>
                    </label>
                    @error('statement')
                        <p id="statement-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                    @enderror
                </div>

                <button type="submit" class="rs-btn w-full sm:w-auto">{{ __('Kirim pengajuan') }}</button>
            </form>
        </section>
        @endguest

        <p class="text-sm text-rs-muted flex flex-wrap gap-x-6 gap-y-2"><a href="{{ route('certificates.index') }}" class="font-semibold text-rs-z7 underline underline-offset-4">{{ __('Tentang sertifikat pendakian') }}</a><a href="{{ route('privacy.policy') }}" class="font-semibold text-rs-z7 underline underline-offset-4">{{ __('Kebijakan privasi') }}</a></p>
    </div>
</div>
@endsection
