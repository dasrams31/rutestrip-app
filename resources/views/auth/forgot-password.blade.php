@extends('layouts.app')

@section('title', __('Lupa kata sandi'))

@section('content')
@component('partials.rs-auth-shell', [
    'eyebrow' => __('Lupa kata sandi'),
    'title' => __('Ganti kata sandi lewat email.'),
    'lead' => __('Tulis email akunmu. Kami kirim tautan untuk membuat kata sandi baru.'),
    'seed' => 17,
])
<div class="rs-card p-5 sm:p-8">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="rs-label">{{ __('account.login.email') }}</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}"
                   class="rs-input" placeholder="{{ __('nama@email.com') }}" autocomplete="email" inputmode="email" required maxlength="255"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p id="email-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
            @enderror
        </div>

        <button type="submit" class="rs-sign w-full text-base">{{ __('Kirim tautan') }}</button>
    </form>
</div>

<div class="mt-6 text-[0.9375rem]">
    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 min-h-[44px] rs-muted hover:text-[#053b30]">
        <x-icon name="arrow-left" class="w-4 h-4" /> {{ __('Kembali ke halaman masuk') }}
    </a>
</div>
@endcomponent
@endsection
