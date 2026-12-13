@extends('layouts.app')

@section('title', __('Buat kata sandi baru'))

@section('content')
@component('partials.rs-auth-shell', [
    'eyebrow' => __('Lupa kata sandi'),
    'title' => __('Buat kata sandi baru.'),
    'lead' => __('Setelah diganti, semua perangkat lain keluar dari akun ini.'),
    'seed' => 19,
])
<div class="rs-card p-5 sm:p-8">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="rs-label">{{ __('account.login.email') }}</label>
            <input type="email" name="email" id="email" value="{{ old('email', $email) }}"
                   class="rs-input" autocomplete="username" inputmode="email" required maxlength="255"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p id="email-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                <p class="mt-2"><a href="{{ route('password.request') }}" class="inline-flex items-center min-h-[44px] font-semibold text-[#047857] underline decoration-2 underline-offset-4">{{ __('Minta tautan baru') }}</a></p>
            @enderror
        </div>

        <div>
            <label for="password" class="rs-label">{{ __('Kata sandi baru') }}</label>
            <input type="password" name="password" id="password" class="rs-input" autocomplete="new-password" required minlength="8"
                   aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
            <p id="password-hint" class="rs-hint">{{ __('Minimal 8 karakter.') }}</p>
            @error('password')
                <p id="password-error" class="rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="rs-label">{{ __('Ulangi kata sandi baru') }}</label>
            <input type="password" name="password_confirmation" id="password_confirmation" class="rs-input" autocomplete="new-password" required minlength="8">
        </div>

        <button type="submit" class="rs-sign w-full text-base">{{ __('Simpan kata sandi') }}</button>
    </form>
</div>
@endcomponent
@endsection
