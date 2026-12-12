{{-- Hiker title (BadgeService::title). $title; $own = show what the next title takes. --}}
@if($title['level'] > 0)
<div class="rs-card p-4 sm:p-5">
    <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-1">
        <div class="min-w-0">
            <p class="text-sm rs-muted">{{ __('Gelar pendaki') }}</p>
            <p class="rs-display uppercase text-3xl sm:text-4xl leading-none text-[#053b30] mt-1 [overflow-wrap:anywhere]">{{ $title['name'] }}</p>
        </div>
        <p class="text-sm font-semibold text-[#053b30]">{{ __('Tingkat :level dari :of', ['level' => $title['level'], 'of' => $title['of']]) }}</p>
    </div>
    <div class="mt-3 flex gap-1.5" aria-hidden="true">
        @for($i = 1; $i <= $title['of']; $i++)
        <span class="h-2 flex-1 rounded-full {{ $i <= $title['level'] ? 'bg-[#047857]' : 'bg-[#053b30]/15' }}"></span>
        @endfor
    </div>
    @if(($own ?? false) && $title['next'])
    <p class="mt-3 text-sm rs-muted leading-relaxed"><span class="font-semibold text-[#053b30]">{{ __('Berikutnya: :name.', ['name' => $title['next']['name']]) }}</span> {{ $title['next']['how'] }}</p>
    @endif
</div>
@endif
