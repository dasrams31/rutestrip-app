{{-- A list of hikers with a follow button each. Params: people (SocialPresenter::people()). --}}
@php $me = auth()->user(); @endphp
<ul class="rs-card divide-y divide-[#ece9de]">
    @foreach($people as $person)
    <li class="flex items-center gap-3 px-4 sm:px-5 py-3">
        <a href="{{ route('profiles.show', $person['id']) }}" tabindex="-1" aria-hidden="true" class="shrink-0 rounded-lg">
            @include('linimasa.partials.avatar', ['name' => $person['name'], 'photo' => $person['avatar_url'] ?? null, 'size' => 'md'])
        </a>
        <div class="min-w-0 flex-1">
            <a href="{{ route('profiles.show', $person['id']) }}" class="font-semibold hover:underline underline-offset-2 [overflow-wrap:anywhere]">{{ $person['name'] }}</a>
            @if(filled($person['bio']))
            <p class="text-sm rs-muted truncate">{{ $person['bio'] }}</p>
            @endif
        </div>
        @if($me && (int) $me->id !== (int) $person['id'])
        @include('linimasa.partials.follow-button', ['userId' => $person['id'], 'following' => $person['is_following'], 'main' => false, 'name' => $person['name']])
        @endif
    </li>
    @endforeach
</ul>
