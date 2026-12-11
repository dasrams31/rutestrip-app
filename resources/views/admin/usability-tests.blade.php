@extends('layouts.app')

@section('title', __('Uji kegunaan') . ' | ' . __('Panel admin'))

@php
    $resultLabel = ['berhasil' => __('Berhasil'), 'dibantu' => __('Dibantu'), 'gagal' => __('Gagal')];
    $clock = fn ($s) => $s === null || $s === '' ? '-' : floor($s / 60) . ':' . str_pad($s % 60, 2, '0', STR_PAD_LEFT);
@endphp

@section('content')
@include('partials.rs-kit')
<div class="rs-app pb-16">
    @include('partials.rs-head', [
        'eyebrow' => __('Panel admin'),
        'title' => __('Hasil uji kegunaan prototipe.'),
        'lead' => trans_choice('{0} Belum ada peserta yang mengisi.|[1,*] :count peserta sudah mengisi.', $count, ['count' => $count]),
        'width' => 'max-w-7xl',
        'seed' => 131,
        'tabs' => \App\Support\AdminNav::tabs('usability'),
    ])

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm rs-muted">{{ __('Bagikan tautan ini ke peserta:') }} <a class="font-semibold underline" href="{{ route('usability.create') }}">{{ route('usability.create') }}</a></p>
            <a href="{{ route('admin.usability.export') }}" class="rs-btn-sm inline-flex items-center justify-center px-4 rounded-lg font-bold bg-[#047857] text-white hover:bg-[#053b30]">{{ __('Unduh CSV') }}</a>
        </div>

        @if($count > 0)
        <section class="mt-8" aria-labelledby="task-title">
            <h2 id="task-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Per tugas') }}</h2>
            <div class="mt-4 rs-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left rs-muted">
                            <th class="p-3">{{ __('Tugas') }}</th>
                            <th class="p-3">{{ __('Alur') }}</th>
                            <th class="p-3 text-right">{{ __('Berhasil sendiri') }}</th>
                            <th class="p-3 text-right">{{ __('Dibantu') }}</th>
                            <th class="p-3 text-right">{{ __('Gagal') }}</th>
                            <th class="p-3 text-right">{{ __('Rata-rata waktu') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($perTask as $key => $t)
                        <tr class="border-t border-[#dcd8c9] align-top">
                            <td class="p-3"><span class="font-semibold uppercase">{{ $key }}</span> {{ $t['text'] }}</td>
                            <td class="p-3 rs-num">{{ $t['flow'] }}</td>
                            <td class="p-3 text-right rs-num font-semibold">{{ $t['berhasil'] }} / {{ $count }}</td>
                            <td class="p-3 text-right rs-num">{{ $t['dibantu'] }}</td>
                            <td class="p-3 text-right rs-num">{{ $t['gagal'] }}</td>
                            <td class="p-3 text-right rs-num">{{ $clock($t['avg_seconds']) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="mt-10" aria-labelledby="people-title">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 id="people-title" class="rs-display uppercase text-3xl leading-none text-[#053b30]">{{ __('Per peserta') }}</h2>
                <p class="text-sm rs-muted">{{ __('Rata-rata skor SUS') }}: <span class="font-semibold rs-num text-[#053b30]">{{ number_format($avgScore, 1) }}</span></p>
            </div>
            <ul class="mt-4 space-y-4">
                @foreach($responses as $r)
                <li class="rs-card p-4 sm:p-6">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h3 class="font-semibold">P{{ $loop->iteration }} · {{ $r->respondent_name }}
                            <span class="font-normal rs-muted">({{ $r->experience }}{{ $r->age ? ', ' . $r->age . ' ' . __('tahun') : '' }}, {{ $r->name_consent ? __('nama boleh dicantumkan') : __('nama tidak dicantumkan') }})</span></h3>
                        <p class="text-sm">{{ __('SUS') }} <span class="rs-display rs-num text-2xl text-[#053b30]">{{ number_format($r->score, 1) }}</span></p>
                    </div>
                    <dl class="mt-3 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-sm">
                        @foreach($perTask as $key => $t)
                        @php $one = $r->tasks[$key] ?? []; @endphp
                        <div class="min-w-0">
                            <dt class="rs-muted uppercase">{{ $key }}</dt>
                            <dd class="font-semibold">{{ $resultLabel[$one['result'] ?? ''] ?? '-' }} <span class="font-normal rs-num rs-muted">{{ $clock($one['seconds'] ?? null) }}</span></dd>
                            @if(!empty($one['note']))<dd class="mt-1 break-words">{{ $one['note'] }}</dd>@endif
                        </div>
                        @endforeach
                    </dl>
                    @if($r->offline_answer)
                    <p class="mt-3 text-sm"><span class="rs-muted">{{ __('Yang bisa dipakai tanpa sinyal') }}:</span> {{ $r->offline_answer }}</p>
                    @endif
                    @if($r->notes)
                    <p class="mt-2 text-sm"><span class="rs-muted">{{ __('Masukan') }}:</span> {{ $r->notes }}</p>
                    @endif
                    <p class="mt-2 text-xs rs-muted">{{ $r->submitted_at?->translatedFormat('j M Y, H:i') }}</p>
                </li>
                @endforeach
            </ul>
        </section>
        @endif
    </div>
</div>
@endsection
