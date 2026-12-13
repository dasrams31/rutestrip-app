@extends('layouts.app')

@section('title', __('Hapus akun'))
@section('meta_description', __('Cara menghapus akun RuteStrip di situs, AI Chat, dan aplikasi Android, apa saja yang ikut terhapus, dan apa yang tetap disimpan.'))

@php
    $email = config('services.contact.email');
    $deleted = session('deleted');
    $gone = [
        __('Profil: nama, email, bio, dan kata sandi.'),
        __('Jalur yang kamu sukai dan riwayat pencarian.'),
        __('Ulasan dan rating jalur.'),
        __('Pesan di Obrolan Pendaki.'),
        __('Kiriman linimasa beserta fotonya, komentar, suka, simpanan, dan daftar ikuti.'),
        __('Tautan berbagi lokasi beserta posisinya.'),
        __('Sertifikat pendakian beserta fotonya. Tautan sertifikat tidak bisa dibuka lagi.'),
        __('Riwayat percakapan di RuteStrip AI Chat.'),
        __('Catatan aktivitas akunmu.'),
    ];
    $kept = [
        __('Jalur GPX yang kamu unggah atau kirim tetap ada untuk pendaki lain, tanpa namamu. Kalau jalur itu juga mau dihapus, hubungi kami sebelum menghapus akun.'),
        __('Catatan moderasi yang menyebut namamu, misalnya laporan atas pesanmu, terhapus sendiri setelah 180 hari.'),
        __('Data di HP-mu, seperti jalur tersimpan dan rekaman di aplikasi. Hapus dengan mencopot aplikasi atau lewat Hapus data di pengaturan HP.'),
    ];
@endphp

@include('partials.rs-kit')

@section('content')
<div class="rs-app">
    @include('partials.rs-head', [
        'eyebrow' => __('Akun RuteStrip'),
        'title' => __('Hapus akun'),
        'lead' => __('Satu akun dipakai di situs rutestrip.ai.id, RuteStrip AI Chat, dan aplikasi Android. Menghapusnya berlaku untuk ketiganya.'),
        'seed' => 29,
        'width' => 'max-w-4xl',
    ])

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-10">
        @if($deleted)
        <section class="rs-card p-5 sm:p-7" role="status">
            <h2 class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Akunmu sudah dihapus.') }}</h2>
            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Kamu sudah keluar dari situs. Di aplikasi Android dan AI Chat, kamu akan diminta masuk lagi dan akun lama tidak bisa dipakai.') }}</p>
        </section>
        @endif

        <section aria-labelledby="cara-title">
            <h2 id="cara-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Caranya') }}</h2>
            <ol class="mt-3 space-y-2 text-rs-ink leading-relaxed list-decimal pl-5">
                <li>{{ __('Masuk ke akunmu di rutestrip.ai.id.') }}</li>
                <li>{{ __('Buka halaman ini lagi, atau Pengaturan akun lalu Hapus akun.') }}</li>
                <li>{{ __('Ketik kata sandimu, centang kotak persetujuan, lalu tekan Hapus akun.') }}</li>
            </ol>
            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Akun dihapus saat itu juga dan tidak bisa dikembalikan.') }}</p>
        </section>

        <section aria-labelledby="gone-title">
            <h2 id="gone-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Yang ikut terhapus') }}</h2>
            <ul class="mt-3 space-y-2 text-rs-ink leading-relaxed list-disc pl-5">
                @foreach($gone as $item)<li>{{ $item }}</li>@endforeach
            </ul>
        </section>

        <section aria-labelledby="kept-title">
            <h2 id="kept-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Yang tetap ada') }}</h2>
            <ul class="mt-3 space-y-2 text-rs-ink leading-relaxed list-disc pl-5">
                @foreach($kept as $item)<li>{{ $item }}</li>@endforeach
            </ul>
        </section>

        @unless($deleted)
        <section class="rs-card p-5 sm:p-7" aria-labelledby="form-title">
            <h2 id="form-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Hapus akunku') }}</h2>
            @guest
            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Masuk dulu supaya kami tahu akun mana yang dihapus. Setelah masuk, kamu kembali ke halaman ini.') }}</p>
            <a href="{{ route('login') }}" class="rs-btn w-full sm:w-auto mt-5">{{ __('Masuk') }}</a>
            @else
            @if($user->isAdmin())
            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Akun admin tidak bisa dihapus dari halaman ini.') }}</p>
            @else
            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Akun yang akan dihapus:') }} <span class="font-semibold break-all">{{ $user->email }}</span></p>
            <form method="POST" action="{{ route('account.destroy') }}" class="mt-5 space-y-5">
                @csrf
                @method('DELETE')
                <input type="email" name="username" value="{{ $user->email }}" autocomplete="username" class="hidden" tabindex="-1" aria-hidden="true" readonly>

                <div>
                    <label for="current_password" class="rs-label">{{ __('Kata sandi') }}</label>
                    <input type="password" name="current_password" id="current_password" autocomplete="current-password" required
                           class="rs-input" @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
                    @error('current_password')
                        <p id="current_password-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                    @enderror
                </div>

                <div>
                    <label class="flex items-start gap-3 min-h-[44px] cursor-pointer">
                        <input type="checkbox" name="confirm" value="1" required class="rs-check mt-1" @error('confirm') aria-invalid="true" aria-describedby="confirm-error" @enderror>
                        <span>{{ __('Saya mengerti akun dan isinya dihapus permanen dan tidak bisa dikembalikan.') }}</span>
                    </label>
                    @error('confirm')
                        <p id="confirm-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                    @enderror
                </div>

                <button type="submit" class="inline-flex items-center justify-center gap-2 min-h-[48px] w-full sm:w-auto px-5 rounded-lg font-bold text-white bg-[#b91c1c] border-2 border-[#b91c1c] hover:bg-[#991b1b] hover:border-[#991b1b]">
                    <x-icon name="trash" class="w-5 h-5 shrink-0" /><span>{{ __('Hapus akun') }}</span>
                </button>
            </form>
            @endif
            @endguest
        </section>
        @endunless

        <section aria-labelledby="bantuan-title">
            <h2 id="bantuan-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Tidak bisa masuk?') }}</h2>
            <p class="mt-3 text-rs-ink leading-relaxed">
                {{ __('Kalau kamu lupa kata sandi atau tidak bisa membuka akunmu, minta penghapusan lewat') }}
                @if($email)
                <a href="mailto:{{ $email }}" class="font-semibold text-rs-z7 underline underline-offset-4 break-all">{{ $email }}</a>
                @else
                <a href="https://www.instagram.com/rutestrip.ai.id/" target="_blank" rel="noopener" class="font-semibold text-rs-z7 underline underline-offset-4">Instagram @rutestrip.ai.id</a>
                @endif
                {{ __('dengan menyebut alamat email akunmu.') }}
            </p>
            <p class="mt-3"><a href="{{ route('privacy.policy') }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Baca Kebijakan Privasi') }}</a></p>
        </section>
    </div>
</div>
@endsection
