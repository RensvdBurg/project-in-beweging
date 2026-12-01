@extends('admin::layout')

@php
    $difficultyTone = [
        'Beginner' => 'bg-teal-soft text-teal-text',
        'Gevorderd' => 'bg-orange-soft text-orange',
        'Expert' => 'bg-red-50 text-red-600',
    ];
@endphp

@section('title', 'Challenges | Admin | UpMove')
@section('back', route('admin.dashboard'))
@section('heading', 'Challenges')
@section('subheading', $challenges->total().' '.($challenges->total() === 1 ? 'challenge' : 'challenges'))

@section('actions')
    <a href="{{ route('admin.challenges.create') }}" class="admin-btn admin-btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /></svg>
        Challenge toevoegen
    </a>
@endsection

@section('content')
    @include('admin::partials.search', ['action' => route('admin.challenges.index'), 'search' => $search, 'placeholder' => 'Zoek op titel, beschrijving of moeilijkheid'])

    <ul class="admin-card overflow-hidden">
        @forelse ($challenges as $challenge)
            <li class="admin-row flex flex-wrap items-center gap-4 px-5 py-4">
                <img src="{{ $challenge->imageUrl(160) }}" alt="" loading="lazy" class="h-16 w-16 shrink-0 rounded-xl bg-[#f4f6f8] object-cover">
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[14px] font-bold"><span class="admin-muted font-semibold">#{{ $challenge->id }}</span> {{ $challenge->title }}</span>
                    @if ($challenge->description_extra)
                        <span class="admin-muted mt-0.5 block truncate text-[12px]">{{ $challenge->description_extra }}</span>
                    @endif
                    <span class="mt-1.5 flex flex-wrap gap-1.5 text-[11px] font-bold">
                        <span class="rounded-full px-2 py-0.5 {{ $difficultyTone[$challenge->difficulty] ?? 'bg-[#f4f6f8]' }}">{{ $challenge->difficulty }}</span>
                        <span class="rounded-full bg-[#f4f6f8] px-2 py-0.5 admin-muted">{{ $challenge->kcal_burned }} kcal</span>
                        <span class="rounded-full bg-[#f4f6f8] px-2 py-0.5 admin-muted">{{ $challenge->xp_reward }} XP</span>
                        <span class="rounded-full bg-[#f4f6f8] px-2 py-0.5 admin-muted">{{ $challenge->completions_count }}× voltooid</span>
                    </span>
                </span>
                <span class="flex shrink-0 gap-1.5">
                    <a href="{{ route('admin.challenges.edit', $challenge) }}" class="admin-btn admin-btn-secondary admin-btn-sm">Bewerken</a>
                    <form method="post" action="{{ route('admin.challenges.destroy', $challenge) }}" data-confirm="De challenge &quot;{{ $challenge->title }}&quot; en de {{ $challenge->completions_count }} voltooiingen worden verwijderd. Verdiende XP blijft staan.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Verwijderen</button>
                    </form>
                </span>
            </li>
        @empty
            <li class="admin-muted p-5 text-[12px]">Geen challenges gevonden.</li>
        @endforelse
    </ul>

    @include('admin::partials.pagination', ['paginator' => $challenges])
@endsection
