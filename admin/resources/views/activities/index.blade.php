@extends('admin::layout')

@section('title', 'Activiteiten | Admin | UpMove')
@section('back', route('admin.dashboard'))
@section('heading', 'Activiteiten')
@section('subheading', $activities->total().' '.($activities->total() === 1 ? 'activiteit' : 'activiteiten'))

@section('content')
    @include('admin::partials.search', ['action' => route('admin.activities.index'), 'search' => $search, 'placeholder' => 'Zoek op titel, beschrijving of gebruikersnaam'])

    <ul class="admin-card overflow-hidden">
        @forelse ($activities as $activity)
            @php $imageUrl = $activity->imageUrl(); @endphp
            <li class="admin-row flex flex-wrap items-start gap-4 px-5 py-4">
                @if ($imageUrl)
                    <img src="{{ $imageUrl }}" alt="" loading="lazy" class="h-20 w-20 shrink-0 rounded-xl bg-[#f4f6f8] object-cover">
                @else
                    <span class="grid h-20 w-20 shrink-0 place-items-center rounded-xl bg-teal-soft text-teal-text" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M4 16l4.5-4.5a2 2 0 0 1 2.8 0L16 16m-2-2 1.5-1.5a2 2 0 0 1 2.8 0L20 14M6 20h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                @endif
                <span class="min-w-0 flex-1">
                    <span class="block text-[14px] font-bold">{{ $activity->title }}</span>
                    <span class="admin-muted block text-[12px] font-semibold">
                        door
                        @if ($activity->user)
                            <a href="{{ route('admin.users.edit', $activity->user) }}" class="font-bold text-orange hover:underline">{{ $activity->user->username }}</a>
                        @else
                            onbekend
                        @endif
                        · {{ $activity->created_at?->format('d-m-Y H:i') }}
                    </span>
                    <span class="mt-1.5 block whitespace-pre-line text-[13px] leading-relaxed">{{ \Illuminate\Support\Str::limit($activity->description, 300) }}</span>
                    <span class="mt-2 flex flex-wrap gap-1.5 text-[11px] font-bold">
                        <span class="rounded-full bg-orange-soft px-2 py-0.5 text-orange">{{ $activity->likes_count }} {{ $activity->likes_count === 1 ? 'like' : 'likes' }}</span>
                        <span class="rounded-full bg-[#f4f6f8] px-2 py-0.5 admin-muted">{{ $activity->comments_count }} {{ $activity->comments_count === 1 ? 'reactie' : 'reacties' }}</span>
                    </span>
                </span>
                <form method="post" action="{{ route('admin.activities.destroy', $activity) }}" class="shrink-0" data-confirm="De activiteit &quot;{{ $activity->title }}&quot; wordt met afbeelding, likes en reacties verwijderd.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Verwijderen</button>
                </form>
            </li>
        @empty
            <li class="admin-muted p-5 text-[12px]">Geen activiteiten gevonden.</li>
        @endforelse
    </ul>

    @include('admin::partials.pagination', ['paginator' => $activities])
@endsection
