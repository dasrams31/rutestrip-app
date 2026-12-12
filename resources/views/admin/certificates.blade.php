@extends('layouts.app')

@section('title', __('Sertifikat') . ' | ' . __('Panel admin'))

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'eyebrow' => __('Panel admin'),
        'title' => __('Pengajuan sertifikat pendakian.'),
        'lead' => __('Terbitkan kalau foto memperlihatkan pendakinya di gunung atau jalur yang dipilih. Lokasi dan waktu dari foto hanya petunjuk: banyak foto tidak menyimpannya, dan datanya bisa diubah.'),
        'width' => 'max-w-7xl',
        'seed' => 97,
        'tabs' => \App\Support\AdminNav::tabs('certificates'),
    ])

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(session('error'))
        <p class="mt-6 rs-card px-5 py-4 text-[#7f1d1d] font-medium" role="alert">{{ session('error') }}</p>
        @endif

        <section class="mt-8" aria-labelledby="pending-title">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 id="pending-title" class="rs-display uppercase text-[clamp(2rem,6vw,2.75rem)] leading-none text-[#053b30]">{{ __('Menunggu keputusan') }}</h2>
                <p class="text-sm rs-muted">{{ __(':count pengajuan menunggu', ['count' => $pending->count()]) }}</p>
            </div>

            @if($pending->isEmpty())
            <div class="mt-4 rs-card px-5 py-10 text-center">
                <p class="font-semibold">{{ __('Tidak ada pengajuan.') }}</p>
                <p class="mt-1 text-sm rs-muted">{{ __('Pengajuan muncul di sini saat pendaki mengirim foto dari halaman sertifikat.') }}</p>
            </div>
            @else
            <ol class="mt-4 space-y-4">
                @foreach($pending as $c)
                <li class="rs-card overflow-hidden">
                    <article aria-labelledby="cert-{{ $c->id }}" class="md:grid md:grid-cols-12">
                        <a href="{{ $c->photoUrl() }}" target="_blank" rel="noopener" class="block md:col-span-5 bg-[#ece9de]">
                            <img src="{{ $c->photoUrl() }}" alt="{{ __('Foto yang dikirim :name', ['name' => $c->hiker_name]) }}" class="w-full h-full max-h-[26rem] object-contain">
                        </a>
                        <div class="md:col-span-7 min-w-0 flex flex-col">
                            <div class="px-4 sm:px-5 pt-4">
                                <header class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                                    <h3 id="cert-{{ $c->id }}" class="font-semibold [overflow-wrap:anywhere]">{{ $c->route_name }}</h3>
                                    <span class="rs-num text-sm rs-muted">{{ $c->code }}</span>
                                </header>
                                <p class="mt-1 text-sm rs-muted">
                                    {{ __('Diajukan oleh') }}
                                    @if($c->user)
                                    <a href="{{ route('admin.users.show', $c->user) }}" class="text-[#047857] hover:underline underline-offset-2">{{ $c->user->name }}</a>
                                    @endif
                                    · {{ $c->created_at?->translatedFormat('j M Y, H:i') }}
                                </p>
                                @if($c->isCustomRoute())
                                <p class="mt-2 text-sm font-semibold text-[#78350f] bg-[#fef3c7] rounded px-2 py-1 inline-block">{{ __('Gunung dan jalur ditulis sendiri oleh pendaki, tidak ada jalur pembanding.') }}</p>
                                @endif
                                <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                    <div><dt class="rs-muted">{{ __('Nama di sertifikat') }}</dt><dd class="font-semibold [overflow-wrap:anywhere]">{{ $c->hiker_name }}</dd></div>
                                    <div><dt class="rs-muted">{{ __('Tanggal pendakian') }}</dt><dd class="font-semibold">{{ $c->hiked_on->translatedFormat('j F Y') }}</dd></div>
                                    <div>
                                        <dt class="rs-muted">{{ __('Lokasi di foto') }}</dt>
                                        <dd class="font-semibold">
                                            @if($c->photo_lat !== null)
                                            <a href="https://www.openstreetmap.org/?mlat={{ $c->photo_lat }}&amp;mlon={{ $c->photo_lng }}#map=14/{{ $c->photo_lat }}/{{ $c->photo_lng }}" target="_blank" rel="noopener" class="text-[#047857] hover:underline">{{ round($c->photo_lat, 4) }}, {{ round($c->photo_lng, 4) }}</a>
                                            @if($c->photo_distance_km !== null)
                                            <span class="block font-normal {{ $c->photo_distance_km <= 2 ? 'text-[#065f46]' : 'text-[#991b1b]' }}">{{ __(':km km dari jalur', ['km' => number_format($c->photo_distance_km, 2)]) }}</span>
                                            @endif
                                            @else
                                            <span class="font-normal rs-muted">{{ __('Tidak ada di foto') }}</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="rs-muted">{{ __('Waktu di foto') }}</dt>
                                        <dd class="font-semibold">
                                            @if($c->photo_taken_at)
                                            {{ $c->photo_taken_at->translatedFormat('j M Y, H:i') }}
                                            <span class="block font-normal {{ $c->photo_taken_at->isSameDay($c->hiked_on) ? 'text-[#065f46]' : 'text-[#991b1b]' }}">{{ $c->photo_taken_at->isSameDay($c->hiked_on) ? __('Sama dengan tanggal pendakian') : __('Beda dengan tanggal pendakian') }}</span>
                                            @else
                                            <span class="font-normal rs-muted">{{ __('Tidak ada di foto') }}</span>
                                            @endif
                                        </dd>
                                    </div>
                                    @if($c->summit_elevation_m)
                                    <div><dt class="rs-muted">{{ __('Ketinggian puncak') }}</dt><dd class="font-semibold rs-num">{{ number_format($c->summit_elevation_m, 0, ',', '.') }} mdpl</dd></div>
                                    @endif
                                    @if($c->team_name)
                                    <div><dt class="rs-muted">{{ __('Rombongan atau komunitas') }}</dt><dd class="font-semibold [overflow-wrap:anywhere]">{{ $c->team_name }}</dd></div>
                                    @endif
                                    @if($c->quote)
                                    <div class="col-span-2"><dt class="rs-muted">{{ __('Kutipan (tampil di sertifikat)') }}</dt><dd class="font-semibold [overflow-wrap:anywhere]">{{ $c->quote }}</dd></div>
                                    @endif
                                </dl>
                                <p class="mt-3 text-sm rs-muted">{{ $c->photo_public ? __('Foto akan tampil di halaman sertifikat.') : __('Foto tidak ditampilkan di halaman sertifikat.') }}</p>
                            </div>
                            <div class="mt-4 md:mt-auto px-4 sm:px-5 py-3 border-t rs-rule bg-[#faf9f4] flex flex-col sm:flex-row sm:items-end gap-3">
                                <form method="POST" action="{{ route('admin.certificates.approve', $c) }}">
                                    @csrf
                                    <button type="submit" class="rs-btn-sm w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-lg font-bold bg-[#047857] text-white hover:bg-[#053b30]">{{ __('Terbitkan') }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.certificates.reject', $c) }}" class="flex flex-col sm:flex-row gap-2 sm:items-end grow">
                                    @csrf
                                    <label class="grow text-sm">
                                        <span class="rs-muted">{{ __('Alasan penolakan (dilihat pendaki)') }}</span>
                                        <input type="text" name="review_note" maxlength="300" required class="mt-1 w-full rounded-lg border rs-rule px-3 py-2">
                                    </label>
                                    <button type="submit" class="rs-btn-sm w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-lg font-bold bg-white text-[#991b1b] border-2 border-[#b91c1c] hover:bg-[#fef2f2]">{{ __('Tolak') }}</button>
                                </form>
                            </div>
                            @error('review_note')
                            <p class="px-4 sm:px-5 pb-3 rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
                            @enderror
                        </div>
                    </article>
                </li>
                @endforeach
            </ol>
            @endif
        </section>

        @if($decided->isNotEmpty())
        <section class="mt-12" aria-labelledby="decided-title">
            <h2 id="decided-title" class="rs-display uppercase text-[clamp(2rem,6vw,2.75rem)] leading-none text-[#053b30]">{{ __('Keputusan terakhir') }}</h2>
            <div class="mt-4 rs-card rs-table-wrap">
                <table class="rs-table">
                    <thead><tr><th>{{ __('Kode') }}</th><th>{{ __('Nama') }}</th><th>{{ __('Jalur') }}</th><th>{{ __('Status') }}</th><th>{{ __('Diputuskan') }}</th></tr></thead>
                    <tbody>
                        @foreach($decided as $c)
                        <tr>
                            <td class="rs-num whitespace-nowrap"><a href="{{ route('certificates.show', $c) }}" class="text-[#047857] hover:underline">{{ $c->code }}</a></td>
                            <td>{{ $c->hiker_name }}</td>
                            <td>{{ $c->route_name }}</td>
                            <td>{{ $c->statusLabel() }}@if($c->review_note)<span class="block text-sm rs-muted">{{ $c->review_note }}</span>@endif</td>
                            <td class="whitespace-nowrap">{{ $c->reviewed_at?->translatedFormat('j M Y, H:i') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        @endif
    </div>
</div>
@endsection
