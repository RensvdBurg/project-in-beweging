@extends('admin::layout')

@section('title', 'Vrienden | Admin | UpMove')
@section('back', route('admin.dashboard'))
@section('heading', 'Vrienden')
@section('subheading', $acceptedCount.' '.($acceptedCount === 1 ? 'vriendschap' : 'vriendschappen').' · '.$pendingCount.' '.($pendingCount === 1 ? 'openstaand verzoek' : 'openstaande verzoeken'))

@section('content')
    {{-- Filter op status en zoeken op naam of gebruikersnaam van een van beide gebruikers. --}}
    <form method="get" action="{{ route('admin.friendships.index') }}" class="mb-4 flex flex-wrap gap-2" role="search">
        <label class="w-full sm:w-60">
            <span class="sr-only">Status</span>
            <select name="status" class="admin-input">
                <option value="">Alles</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="relative min-w-0 flex-1">
            <span class="sr-only">Zoeken</span>
            <svg class="admin-muted pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="m20 20-4.2-4.2M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            </svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Zoek op naam of gebruikersnaam" class="admin-input pl-9">
        </label>
        <button type="submit" class="admin-btn admin-btn-primary">Filteren</button>
        @if ($search !== '' || $status !== '')
            <a href="{{ route('admin.friendships.index') }}" class="admin-btn admin-btn-secondary">Wissen</a>
        @endif
    </form>

    <ul class="admin-card overflow-hidden">
        @forelse ($friendships as $friendship)
            @php
                $accepted = $friendship->status === \App\Models\Friendship::ACCEPTED;
                $people = [$friendship->sender, $friendship->receiver];
            @endphp
            <li class="admin-row flex flex-wrap items-center gap-4 px-5 py-4">
                {{-- De twee gebruikers; bij een verzoek wijst de pijl van afzender naar ontvanger. --}}
                <span class="flex min-w-0 flex-1 flex-wrap items-center gap-3">
                    @foreach ($people as $index => $person)
                        @if ($index === 1)
                            <span @class(['grid h-8 w-8 shrink-0 place-items-center rounded-full', 'bg-teal-soft text-teal-text' => $accepted, 'bg-orange-soft text-orange' => ! $accepted])
                                aria-label="{{ $accepted ? 'zijn vrienden met' : 'stuurde een verzoek aan' }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    @if ($accepted)
                                        <path d="M7 8 3 12l4 4M17 8l4 4-4 4M3 12h18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    @else
                                        <path d="M5 12h14m-5-5 5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    @endif
                                </svg>
                            </span>
                        @endif
                        @if ($person)
                            <a href="{{ route('admin.users.edit', $person) }}" class="admin-card-hover flex min-w-0 items-center gap-2.5 rounded-xl py-1 pr-2">
                                <span class="admin-avatar grid h-9 w-9 shrink-0 place-items-center rounded-full text-[12px] font-extrabold" aria-hidden="true">{{ $person->initials() }}</span>
                                <span class="min-w-0">
                                    <span class="block truncate text-[13px] font-bold">{{ $person->full_name }}</span>
                                    <span class="admin-muted block truncate text-[11px] font-semibold">{{ $person->username }} · {{ number_format($person->xp, 0, ',', '.') }} XP</span>
                                </span>
                            </a>
                        @else
                            <span class="admin-muted text-[12px]">onbekend</span>
                        @endif
                    @endforeach
                </span>

                <span class="flex shrink-0 flex-wrap items-center gap-2">
                    <span @class(['rounded-full px-2.5 py-1 text-[10px] font-extrabold', 'bg-teal-soft text-teal-text' => $accepted, 'bg-orange-soft text-orange' => ! $accepted])>
                        {{ $accepted ? 'Vrienden' : 'Verzoek' }}
                    </span>
                    <span class="admin-muted text-[11px] font-semibold">
                        {{ $accepted ? 'sinds '.$friendship->accepted_at?->format('d-m-Y') : 'verstuurd '.$friendship->created_at?->format('d-m-Y') }}
                    </span>
                    <form method="post" action="{{ route('admin.friendships.destroy', $friendship) }}"
                        data-confirm="{{ $accepted ? 'De vriendschap' : 'Het vriendschapsverzoek' }} tussen {{ $friendship->sender->username ?? 'onbekend' }} en {{ $friendship->receiver->username ?? 'onbekend' }} wordt verwijderd.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Verwijderen</button>
                    </form>
                </span>
            </li>
        @empty
            <li class="admin-muted p-5 text-[12px]">Geen vriendschappen gevonden.</li>
        @endforelse
    </ul>

    @include('admin::partials.pagination', ['paginator' => $friendships])
@endsection
