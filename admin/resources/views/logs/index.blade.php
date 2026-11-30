@extends('admin::layout')

@section('title', 'Logs | Admin | UpMove')
@section('back', route('admin.dashboard'))
@section('heading', 'Logs')
@section('subheading', $logs->total().' '.($logs->total() === 1 ? 'logregel' : 'logregels'))

@section('content')
    {{-- Filter op soort en zoeken in de omschrijving. --}}
    <form method="get" action="{{ route('admin.logs.index') }}" class="mb-4 flex flex-wrap gap-2" role="search">
        <label class="w-full sm:w-60">
            <span class="sr-only">Soort</span>
            <select name="action" class="admin-input">
                <option value="">Alle soorten</option>
                @foreach ($actions as $value => $label)
                    <option value="{{ $value }}" @selected($action === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="relative min-w-0 flex-1">
            <span class="sr-only">Zoeken</span>
            <svg class="admin-muted pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="m20 20-4.2-4.2M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            </svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Zoek in de logs" class="admin-input pl-9">
        </label>
        <button type="submit" class="admin-btn admin-btn-primary">Filteren</button>
        @if ($search !== '' || $action !== '')
            <a href="{{ route('admin.logs.index') }}" class="admin-btn admin-btn-secondary">Wissen</a>
        @endif
    </form>

    <ul class="admin-card overflow-hidden">
        @forelse ($logs as $log)
            @include('admin::partials.log-row', ['log' => $log])
        @empty
            <li class="admin-muted p-5 text-[12px]">Geen logregels gevonden.</li>
        @endforelse
    </ul>

    @include('admin::partials.pagination', ['paginator' => $logs])
@endsection
