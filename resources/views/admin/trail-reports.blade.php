@extends('layouts.app')

@section('title', __('Laporan jalur') . ' | ' . __('Panel admin'))

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'eyebrow' => __('Panel admin'),
        'title' => __('Laporan kondisi jalur.'),
        'lead' => __('Tampilkan laporan yang jelas menyebut apa yang ditemui dan di mana. Tolak yang berisi promosi, data pribadi, atau kabar yang tidak dialami sendiri.'),
        'width' => 'max-w-7xl',
        'seed' => 61,
        'tabs' => \App\Support\AdminNav::tabs('trail-reports'),
    ])

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(session('error'))
        <p class="mt-6 rs-card px-5 py-4 text-[#7f1d1d] font-medium" role="alert">{{ session('error') }}</p>
        @endif

        <section class="mt-8" aria-labelledby="pending-title">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 id="pending-title" class="rs-display uppercase text-[clamp(2rem,6vw,2.75rem)] leading-none text-[#053b30]">{{ __('Menunggu keputusan') }}</h2>
                <p class="text-sm rs-muted">{{ __(':count laporan menunggu', ['count' => $pending->count()]) }}</p>
            </div>

            @if($pending->isEmpty())
            <div class="mt-4 rs-card px-5 py-10 text-center">
                <p class="font-semibold">{{ __('Tidak ada laporan.') }}</p>
                <p class="mt-1 text-sm rs-muted">{{ __('Laporan muncul di sini saat pendaki mengirimnya dari halaman jalur.') }}</p>
            </div>
            @else
            <ol class="mt-4 space-y-4">
                @foreach($pending as $r)
                <li class="rs-card overflow-hidden">
                    <article aria-labelledby="report-{{ $r->id }}">
                        <div class="px-4 sm:px-5 pt-4">
                            <h3 id="report-{{ $r->id }}" class="font-semibold [overflow-wrap:anywhere]">
                                @if($r->route)<a href="{{ route('routes.show', $r->route) }}" class="text-[#047857] hover:underline underline-offset-2">{{ $r->route->name }}</a>@endif
                            </h3>
                            <p class="mt-1 text-sm rs-muted">
                                {{ __('Dikirim oleh') }}
                                @if($r->user)<a href="{{ route('admin.users.show', $r->user) }}" class="text-[#047857] hover:underline underline-offset-2">{{ $r->user->name }}</a>@endif
                                · {{ $r->created_at?->translatedFormat('j M Y, H:i') }}
                            </p>
                            <dl class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
                                <div><dt class="rs-muted">{{ __('Tanggal pendakian') }}</dt><dd class="font-semibold">{{ $r->hiked_on->translatedFormat('j F Y') }}</dd></div>
                                <div><dt class="rs-muted">{{ __('Kondisi') }}</dt><dd class="font-semibold">{{ $r->stateLabel() }}</dd></div>
                                <div><dt class="rs-muted">{{ __('Sumber air') }}</dt><dd class="font-semibold">{{ $r->waterLabel() ?? __('Tidak disebut') }}</dd></div>
                            </dl>
                            <p class="mt-3 leading-relaxed [overflow-wrap:anywhere]">{{ $r->note }}</p>
                        </div>
                        <div class="mt-4 px-4 sm:px-5 py-3 border-t rs-rule bg-[#faf9f4] flex flex-col sm:flex-row sm:items-end gap-3">
                            <form method="POST" action="{{ route('admin.trail-reports.approve', $r) }}">
                                @csrf
                                <button type="submit" class="rs-btn-sm w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-lg font-bold bg-[#047857] text-white hover:bg-[#053b30]">{{ __('Tampilkan') }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.trail-reports.reject', $r) }}" class="flex flex-col sm:flex-row gap-2 sm:items-end grow">
                                @csrf
                                <label class="grow text-sm">
                                    <span class="rs-muted">{{ __('Alasan penolakan (dilihat pendaki)') }}</span>
                                    <input type="text" name="review_note" maxlength="300" required class="mt-1 w-full rounded-lg border rs-rule px-3 py-2">
                                </label>
                                <button type="submit" class="rs-btn-sm w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 rounded-lg font-bold bg-white text-[#991b1b] border-2 border-[#b91c1c] hover:bg-[#fef2f2]">{{ __('Tolak') }}</button>
                            </form>
                        </div>
                    </article>
                </li>
                @endforeach
            </ol>
            @error('review_note')
            <p class="mt-3 rs-error"><x-icon name="exclamation" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $message }}</span></p>
            @enderror
            @endif
        </section>

        @if($decided->isNotEmpty())
        <section class="mt-12" aria-labelledby="decided-title">
            <h2 id="decided-title" class="rs-display uppercase text-[clamp(2rem,6vw,2.75rem)] leading-none text-[#053b30]">{{ __('Keputusan terakhir') }}</h2>
            <div class="mt-4 rs-card rs-table-wrap">
                <table class="rs-table">
                    <thead><tr><th>{{ __('Jalur') }}</th><th>{{ __('Pendaki') }}</th><th>{{ __('Laporan') }}</th><th>{{ __('Status') }}</th><th><span class="sr-only">{{ __('Aksi') }}</span></th></tr></thead>
                    <tbody>
                        @foreach($decided as $r)
                        <tr>
                            <td>{{ $r->route?->name }}</td>
                            <td>{{ $r->user?->name }}</td>
                            <td><span class="block text-sm rs-muted">{{ $r->hiked_on->translatedFormat('j M Y') }} · {{ $r->stateLabel() }}</span>{{ $r->note }}</td>
                            <td>{{ $r->statusLabel() }}@if($r->review_note)<span class="block text-sm rs-muted">{{ $r->review_note }}</span>@endif</td>
                            <td>
                                <form method="POST" action="{{ route('admin.trail-reports.destroy', $r) }}" onsubmit="return confirm(@js(__('Hapus laporan ini?')))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center min-h-[44px] font-semibold text-[#991b1b] underline underline-offset-4">{{ __('Hapus') }}</button>
                                </form>
                            </td>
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
