@extends('admin::layout')

@section('title', 'Meldingen | Admin | UpMove')
@section('back', route('admin.dashboard'))
@section('heading', 'Activiteitsmeldingen')
@section('subheading', $reports->total().' '.($reports->total() === 1 ? 'melding' : 'meldingen'))

@section('actions')
    <a href="{{ route('admin.activities.index') }}" class="admin-btn admin-btn-secondary">Alle activiteiten</a>
@endsection

@section('content')
    @php
        $statusLabels = ['pending' => 'Openstaand', 'dismissed' => 'Afgewezen', 'all' => 'Alles'];
    @endphp

    <form method="get" action="{{ route('admin.reports.index') }}" class="mb-4 flex flex-wrap items-end gap-2" data-admin-report-filter>
        <div class="w-full sm:w-60">
            <span class="admin-label mb-1.5 block">Toon meldingen</span>
            <div data-admin-report-filter-dropdown>
                <details class="admin-filter-dropdown relative">
                    <summary class="admin-input admin-glass-trigger flex cursor-pointer list-none items-center justify-between gap-3" aria-label="Toon meldingen: {{ $statusLabels[$status] }}">
                        <span data-admin-report-filter-current>{{ $statusLabels[$status] }}</span>
                        <svg class="admin-muted shrink-0" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="m7 10 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </summary>
                    <fieldset class="admin-glass-menu" aria-label="Filter activiteitsmeldingen">
                        <legend class="sr-only">Filter activiteitsmeldingen</legend>
                        @foreach ($statusLabels as $filter => $label)
                            <label @class(['admin-glass-option', 'is-active' => $status === $filter])>
                                <input
                                    class="sr-only"
                                    type="radio"
                                    name="status"
                                    value="{{ $filter }}"
                                    data-admin-report-filter-option
                                    data-label="{{ $label }}"
                                    @checked($status === $filter)>
                                <span>{{ $label }}</span>
                                <svg class="admin-glass-check" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="m5 12 4 4L19 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </label>
                        @endforeach
                    </fieldset>
                </details>
            </div>
        </div>
        <button type="submit" class="admin-btn admin-btn-primary">Toepassen</button>
    </form>

    <ul class="admin-card overflow-hidden">
        @forelse ($reports as $report)
            @php
                $activity = $report->activity;
                $imageUrl = $activity->imageUrl();
            @endphp
            <li class="admin-row flex flex-wrap items-start gap-4 px-5 py-5">
                @if ($imageUrl)
                    <img src="{{ $imageUrl }}" alt="" loading="lazy" class="h-20 w-20 shrink-0 rounded-xl bg-[#f4f6f8] object-cover">
                @else
                    <span class="grid h-20 w-20 shrink-0 place-items-center rounded-xl bg-teal-soft text-teal-text" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path d="M4 16l4.5-4.5a2 2 0 0 1 2.8 0L16 16m-2-2 1.5-1.5a2 2 0 0 1 2.8 0L20 14M6 20h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-[14px] font-bold">{{ $activity->title }}</h2>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold {{ $report->status === \App\Models\ActivityReport::PENDING ? 'bg-orange-soft text-orange' : 'bg-[#f4f6f8] admin-muted' }}">
                            {{ $report->status === \App\Models\ActivityReport::PENDING ? 'Openstaand' : 'Afgewezen' }}
                        </span>
                    </div>
                    <p class="admin-muted mt-1 text-[11px] font-semibold">
                        Door
                        <a href="{{ route('admin.users.edit', $activity->user) }}" class="font-bold text-orange hover:underline">{{ $activity->user->username }}</a>
                        · gemeld door
                        <a href="{{ route('admin.users.edit', $report->reporter) }}" class="font-bold text-orange hover:underline">{{ $report->reporter->username }}</a>
                        · {{ $report->created_at?->format('d-m-Y H:i') }}
                    </p>
                    <p class="mt-2 text-[12px] font-bold">Reden: {{ \App\Models\ActivityReport::REASONS[$report->reason] ?? $report->reason }}</p>
                    <p class="mt-1 whitespace-pre-line text-[12px] leading-relaxed">{{ \Illuminate\Support\Str::limit($activity->description, 500) }}</p>
                    @if ($report->details)
                        <p class="mt-2 rounded-xl bg-[#f4f6f8] px-3 py-2 text-[12px] leading-relaxed">
                            <span class="font-bold">Toelichting:</span> {{ $report->details }}
                        </p>
                    @endif
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    @if ($report->status === \App\Models\ActivityReport::PENDING)
                        <form method="post" action="{{ route('admin.reports.dismiss', $report) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="admin-btn admin-btn-secondary admin-btn-sm">Afwijzen</button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('admin.activities.destroy', $activity) }}" data-confirm="De activiteit &quot;{{ $activity->title }}&quot; wordt met afbeelding, likes, reacties en meldingen verwijderd.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">Verwijder activiteit</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="admin-muted p-5 text-[12px]">
                @if ($status === 'pending')
                    Er zijn geen openstaande meldingen.
                @else
                    Geen meldingen gevonden.
                @endif
            </li>
        @endforelse
    </ul>

    @include('admin::partials.pagination', ['paginator' => $reports])
@endsection
