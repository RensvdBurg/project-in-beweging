{{--
    Knop(pen) voor de vriendschap met $user, afhankelijk van $status (App\Services\FriendService):
    none = toevoegen, sent = verzoek annuleren, received = accepteren/weigeren, friends = verwijderen.
    $size: 'sm' (in lijsten) of 'lg' (op het profiel, volle breedte).
--}}
@props(['user', 'status', 'size' => 'sm'])

@php
    $large = $size === 'lg';
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-xl font-bold transition active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange '
        .($large ? 'w-full px-4 py-3 text-sm' : 'px-3 py-2 text-[12px]');
    $primary = $base.' bg-orange text-white hover:brightness-95';
    $secondary = $base.' settings-button bg-[#f4f6f8] text-[#20242a] hover:brightness-95';
    $danger = $base.' text-red-600 hover:bg-red-50';
@endphp

<div @class(['flex shrink-0 gap-2', 'w-full flex-col' => $large])>
    @switch($status)
        @case(\App\Services\FriendService::NONE)
            <form method="post" action="{{ route('friends.store', $user) }}" @class(['w-full' => $large])>
                @csrf
                <button type="submit" class="{{ $primary }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /></svg>
                    {{ $large ? 'Vriend toevoegen' : 'Toevoegen' }}
                </button>
            </form>
            @break

        @case(\App\Services\FriendService::SENT)
            <form method="post" action="{{ route('friends.destroy', $user) }}" @class(['w-full' => $large])>
                @csrf
                @method('DELETE')
                <button type="submit" class="{{ $secondary }}" aria-label="Verzoek aan {{ $user->username }} annuleren">
                    {{ $large ? 'Verzoek verstuurd · annuleren' : 'Annuleren' }}
                </button>
            </form>
            @break

        @case(\App\Services\FriendService::RECEIVED)
            <form method="post" action="{{ route('friends.accept', $user) }}" @class(['w-full' => $large])>
                @csrf
                <button type="submit" class="{{ $primary }}">{{ $large ? 'Vriendschapsverzoek accepteren' : 'Accepteren' }}</button>
            </form>
            <form method="post" action="{{ route('friends.destroy', $user) }}" @class(['w-full' => $large])>
                @csrf
                @method('DELETE')
                <button type="submit" class="{{ $secondary }}">Weigeren</button>
            </form>
            @break

        @case(\App\Services\FriendService::FRIENDS)
            <form method="post" action="{{ route('friends.destroy', $user) }}" @class(['w-full' => $large])
                data-confirm-friend="{{ $user->username }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="{{ $large ? $secondary : $danger }}">
                    {{ $large ? 'Vrienden · verwijderen' : 'Verwijderen' }}
                </button>
            </form>
            @break
    @endswitch
</div>
