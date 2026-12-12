@extends('layouts.app')

{{-- Last step of "Masuk dengan Google" from the Android app: hand the one-time code back to the app (GoogleAuthController@callback). --}}
@section('title', __('Kembali ke aplikasi RuteStrip'))
@section('robots', 'noindex, nofollow')

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'eyebrow' => __('Masuk dengan Google'),
        'title' => __('Kembali ke aplikasi'),
        'lead' => __('Akun Google :name sudah dikenali. Satu ketukan lagi untuk masuk di aplikasi RuteStrip.', ['name' => $name]),
        'width' => 'max-w-3xl',
        'seed' => 57,
    ])

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="rs-card p-4 sm:p-6">
            <a href="{{ $link }}" id="back-to-app" class="rs-sign w-full sm:w-auto">{{ __('Buka aplikasi RuteStrip') }}</a>
            <p class="mt-4 text-sm rs-muted">{{ __('Tombol ini berlaku 2 menit dan hanya untuk aplikasi yang memulainya. Kalau tidak terjadi apa-apa, buka lagi aplikasinya dan ulangi dari tombol Google.') }}</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Try once without a tap; browsers that block it leave the button.
    window.location.href = document.getElementById('back-to-app').href;
</script>
@endpush
