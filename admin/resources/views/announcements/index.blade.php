@extends('admin::layout')

@section('title', 'Mededelingen | Admin | UpMove')
@section('back', route('admin.dashboard'))
@section('heading', 'Mededelingen')
@section('subheading', $visibleCount === 0 ? 'Nu niets zichtbaar op Home' : $visibleCount.' '.($visibleCount === 1 ? 'mededeling' : 'mededelingen').' nu zichtbaar op Home')

@section('actions')
    <a href="{{ route('admin.announcements.create') }}" class="admin-btn admin-btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /></svg>
        Mededeling plaatsen
    </a>
@endsection

@section('content')
    <ul class="admin-card overflow-hidden">
        @forelse ($announcements as $announcement)
            @php
                $visible = $announcement->isVisible();
                $expired = $announcement->is_active && ! $visible;
            @endphp
            <li class="admin-row flex flex-wrap items-start gap-4 px-5 py-4">
                <span class="min-w-0 flex-1">
                    <span class="mb-1.5 flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                        @if ($visible)
                            <span class="rounded-full bg-teal-soft px-2 py-0.5 text-teal-text">Zichtbaar op Home</span>
                        @elseif ($expired)
                            <span class="rounded-full bg-[#f4f6f8] px-2 py-0.5 admin-muted">Verlopen</span>
                        @else
                            <span class="rounded-full bg-[#f4f6f8] px-2 py-0.5 admin-muted">Uit</span>
                        @endif
                        @if ($announcement->ends_at)
                            <span class="admin-muted font-semibold">
                                {{ $announcement->ends_at->isFuture() ? 'tot' : 'liep af op' }} {{ $announcement->ends_at->format('d-m-Y H:i') }}
                            </span>
                        @endif
                    </span>
                    @if ($announcement->title)
                        <span class="block text-[14px] font-bold">{{ $announcement->title }}</span>
                    @endif
                    <span class="mt-0.5 block whitespace-pre-line text-[13px] leading-relaxed">{{ $announcement->message }}</span>
                    <span class="admin-muted mt-1.5 block text-[11px] font-semibold">
                        Geplaatst door {{ $announcement->author->username ?? 'onbekend' }} · {{ $announcement->created_at?->format('d-m-Y H:i') }}
                    </span>
                </span>
                <span class="flex shrink-0 flex-wrap gap-1.5">
                    <form method="post" action="{{ route('admin.announcements.toggle', $announcement) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="admin-btn admin-btn-secondary admin-btn-sm">{{ $announcement->is_active ? 'Uitzetten' : 'Aanzetten' }}</button>
                    </form>
                    <a href="{{ route('admin.announcements.edit', $announcement) }}" class="admin-btn admin-btn-secondary admin-btn-sm">Bewerken</a>
                    <form method="post" action="{{ route('admin.announcements.destroy', $announcement) }}" data-confirm="Deze mededeling wordt permanent verwijderd.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Verwijderen</button>
                    </form>
                </span>
            </li>
        @empty
            <li class="admin-muted p-5 text-[12px]">Nog geen mededelingen. Plaats er een om iets bovenaan Home te tonen.</li>
        @endforelse
    </ul>

    @include('admin::partials.pagination', ['paginator' => $announcements])
@endsection
