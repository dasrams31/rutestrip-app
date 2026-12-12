@extends('layouts.app')

{{-- Entry page of "Bagikan lokasi online": paste the link from the hiker (LiveShareController@enter). --}}
@section('title', __('Lacak lokasi pendaki') . ' | RuteStrip')
@section('meta_description', __('Buka lokasi terakhir pendaki yang membagikan posisinya dari aplikasi RuteStrip. Tempel tautan atau kode lacak yang dikirim pendakinya.'))
@section('canonical', route('live.enter'))

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'eyebrow' => __('Lokasi langsung dari aplikasi RuteStrip'),
        'title' => __('Lacak lokasi pendaki'),
        'lead' => __('Keluarga atau petugas basecamp bisa melihat posisi terakhir pendaki di peta. Tidak perlu masuk akun, cukup tautan dari pendakinya.'),
        'width' => 'max-w-3xl',
        'seed' => 131,
    ])

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <form method="GET" action="{{ route('live.enter') }}" class="rs-card p-4 sm:p-6">
            <label for="kode" class="rs-label">{{ __('Tautan atau kode lacak') }}</label>
            <input type="text" name="kode" id="kode" value="{{ $input }}" required maxlength="200" autocomplete="off" autocapitalize="off" spellcheck="false"
                   class="rs-input" aria-describedby="kode-hint @if($invalid) kode-error @endif" @if($invalid) aria-invalid="true" @endif>
            @if($invalid)
            <p id="kode-error" class="rs-error" role="alert">{{ __('Itu bukan tautan lacak RuteStrip. Salin seluruh tautan yang dikirim pendakinya, lalu tempel lagi.') }}</p>
            @endif
            <p id="kode-hint" class="mt-2 text-sm rs-muted">{{ __('Contoh: :url diikuti 40 huruf dan angka.', ['url' => route('live.enter') . '/']) }}</p>
            <button type="submit" class="rs-btn mt-4 w-full sm:w-auto"><x-icon name="search" class="w-5 h-5 shrink-0" /><span>{{ __('Buka peta lokasi') }}</span></button>
        </form>

        <section class="rs-card p-4 sm:p-6" aria-labelledby="how-title">
            <h2 id="how-title" class="rs-display uppercase text-2xl leading-none text-[#053b30]">{{ __('Cara kerjanya') }}</h2>
            <ol class="mt-4 space-y-3 list-decimal pl-5 text-rs-ink">
                <li>{{ __('Pendaki membuka aplikasi RuteStrip, menyalakan Bagikan lokasi online, dan memilih berapa jam tautannya berlaku.') }}</li>
                <li>{{ __('Pendaki mengirim tautan lacak ke keluarga atau basecamp, misalnya lewat WhatsApp.') }}</li>
                <li>{{ __('Kamu membuka tautan itu, atau menempelnya di kotak di atas. Peta menampilkan posisi terakhir yang terkirim.') }}</li>
            </ol>
            <h3 class="mt-6 font-bold text-rs-ink">{{ __('Yang perlu kamu tahu') }}</h3>
            <ul class="mt-2 space-y-2 list-disc pl-5 text-rs-ink">
                <li>{{ __('Posisi hanya terkirim saat HP pendaki dapat sinyal, jadi bisa tertinggal beberapa menit atau jam di gunung.') }}</li>
                <li>{{ __('Hanya posisi terakhir yang disimpan. Setelah tautan berakhir atau dihentikan, posisinya tidak ditampilkan lagi.') }}</li>
                <li>{{ __('Siapa pun yang memegang tautannya bisa melihat posisi itu. Jangan teruskan ke orang yang tidak dikenal.') }}</li>
            </ul>
            <div class="mt-6 flex flex-col sm:flex-row gap-3">
                <a href="https://app.rutestrip.ai.id" class="rs-btn-ghost">{{ __('Pasang aplikasi RuteStrip') }}</a>
            </div>
        </section>

        <p class="text-sm rs-muted">{{ __('Dalam keadaan darurat hubungi 112 atau Basarnas 115.') }}</p>
    </div>
</div>
@endsection
