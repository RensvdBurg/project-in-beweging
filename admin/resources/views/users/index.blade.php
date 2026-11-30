@extends('admin::layout')

@section('title', 'Gebruikers | Admin | UpMove')
@section('back', route('admin.dashboard'))
@section('heading', 'Gebruikers')
@section('subheading', $users->total().' '.($users->total() === 1 ? 'gebruiker' : 'gebruikers'))

@section('actions')
    <a href="{{ route('admin.users.create') }}" class="admin-btn admin-btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /></svg>
        Gebruiker aanmaken
    </a>
@endsection

@section('content')
    @include('admin::partials.search', ['action' => route('admin.users.index'), 'search' => $search, 'placeholder' => 'Zoek op naam, gebruikersnaam of e-mail'])

    <ul class="admin-card overflow-hidden">
        @forelse ($users as $listedUser)
            <li class="admin-row flex flex-wrap items-center gap-3 px-5 py-4">
                <span class="admin-avatar grid h-11 w-11 shrink-0 place-items-center rounded-full text-[13px] font-extrabold" aria-hidden="true">{{ $listedUser->initials() }}</span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center gap-2">
                        <span class="truncate text-[14px] font-bold">{{ $listedUser->full_name }}</span>
                        @if ($listedUser->is_admin)
                            <span class="shrink-0 rounded-full bg-orange-soft px-2 py-0.5 text-[10px] font-extrabold text-orange">Admin</span>
                        @endif
                    </span>
                    <span class="admin-muted block truncate text-[12px] font-semibold">{{ $listedUser->username }} · {{ $listedUser->email }}</span>
                    <span class="mt-1.5 flex flex-wrap gap-1.5 text-[11px] font-bold">
                        <span class="rounded-full bg-teal-soft px-2 py-0.5 text-teal-text">{{ number_format($listedUser->xp, 0, ',', '.') }} XP</span>
                        <span class="rounded-full bg-[#f4f6f8] px-2 py-0.5 admin-muted">{{ $listedUser->activities_count }} {{ $listedUser->activities_count === 1 ? 'activiteit' : 'activiteiten' }}</span>
                        @php $friendsCount = (int) $listedUser->friends_count; @endphp
                        <a href="{{ route('admin.friendships.index', ['q' => $listedUser->username, 'status' => \App\Models\Friendship::ACCEPTED]) }}"
                            class="rounded-full bg-orange-soft px-2 py-0.5 text-orange hover:underline">{{ $friendsCount }} {{ $friendsCount === 1 ? 'vriend' : 'vrienden' }}</a>
                        <span class="rounded-full bg-[#f4f6f8] px-2 py-0.5 admin-muted">lid sinds {{ $listedUser->created_at?->format('d-m-Y') }}</span>
                    </span>
                </span>
                <span class="flex shrink-0 gap-1.5">
                    <a href="{{ route('admin.users.edit', $listedUser) }}" class="admin-btn admin-btn-secondary admin-btn-sm">Bewerken</a>
                    @unless ($listedUser->is(auth()->user()))
                        <form method="post" action="{{ route('admin.users.destroy', $listedUser) }}" data-confirm="Gebruiker {{ $listedUser->username }} en alle activiteiten, reacties en voltooide challenges worden permanent verwijderd.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Verwijderen</button>
                        </form>
                    @endunless
                </span>
            </li>
        @empty
            <li class="admin-muted p-5 text-[12px]">Geen gebruikers gevonden.</li>
        @endforelse
    </ul>

    @include('admin::partials.pagination', ['paginator' => $users])
@endsection
