@extends('admin::layout')

@php
    // Icoon en kleur per totaal (zelfde iconen als de navigatie).
    $statStyle = [
        'admin.users.index' => ['tone' => 'bg-orange-soft text-orange', 'icon' => 'M16 20c-.4-2.6-2.6-4.5-6-4.5S4.4 17.4 4 20m6-7.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm6.5-6.8a3 3 0 0 1 0 5.6M20 19.5c-.2-1.7-1.1-3-2.6-3.8'],
        'admin.challenges.index' => ['tone' => 'bg-teal-soft text-teal-text', 'icon' => 'M8 4h8v5a4 4 0 0 1-8 0V4ZM8 6H4v2a4 4 0 0 0 4 4m8-6h4v2a4 4 0 0 1-4 4m-4 1v4m-4 3h8m-6-3h4v3'],
        'admin.activities.index' => ['tone' => 'bg-orange-soft text-orange', 'icon' => 'M4 16l4.5-4.5a2 2 0 0 1 2.8 0L16 16m-2-2 1.5-1.5a2 2 0 0 1 2.8 0L20 14M6 20h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z'],
        'admin.friendships.index' => ['tone' => 'bg-teal-soft text-teal-text', 'icon' => 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z'],
    ];
@endphp

@section('title', 'Admin dashboard | UpMove')
@section('heading', 'Welkom, '.auth()->user()->full_name)
@section('subheading', 'Overzicht van UpMove')

@section('content')
    {{-- Totalen; elke kaart linkt naar het bijbehorende overzicht. --}}
    <section class="mb-8" aria-label="Totalen">
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-5">
            @foreach ($stats as $stat)
                @php $style = $statStyle[$stat['route']] ?? $statStyle['admin.users.index']; @endphp
                <li>
                    <a href="{{ route($stat['route']) }}" class="admin-card admin-card-hover flex h-full flex-col gap-3 p-5">
                        <span class="grid h-10 w-10 place-items-center rounded-xl {{ $style['tone'] }}" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                <path d="{{ $style['icon'] }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <span>
                            <span class="block text-[26px] font-extrabold leading-none tracking-tight">{{ number_format($stat['value'], 0, ',', '.') }}</span>
                            <span class="admin-muted mt-1.5 block text-[12px] font-semibold">{{ $stat['label'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
            <li>
                <div class="admin-card flex h-full flex-col gap-3 p-5">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-teal-soft text-teal-text" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                            <path d="m12 3 2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.4 6.7 19.4l1.2-6L3.4 9.3l6-.7L12 3Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <span>
                        <span class="block text-[26px] font-extrabold leading-none tracking-tight">{{ number_format($totalXp, 0, ',', '.') }}</span>
                        <span class="admin-muted mt-1.5 block text-[12px] font-semibold">XP verdiend in totaal</span>
                    </span>
                </div>
            </li>
        </ul>
        <p class="admin-muted mt-3 px-0.5 text-[12px] font-semibold">
            {{ $newUsersThisWeek }} nieuwe {{ $newUsersThisWeek === 1 ? 'gebruiker' : 'gebruikers' }} in de afgelopen 7 dagen
        </p>
    </section>

    <section class="admin-card mb-8 overflow-hidden" aria-labelledby="activity-reports-title">
        <div class="flex flex-wrap items-center justify-between gap-3 p-5">
            <div>
                <h2 id="activity-reports-title" class="text-[15px] font-extrabold">Activiteitsmeldingen</h2>
                <p class="admin-muted mt-1 text-[12px]">
                    {{ $pendingActivityReports }} openstaande {{ $pendingActivityReports === 1 ? 'melding' : 'meldingen' }}
                </p>
            </div>
            <a href="{{ route('admin.reports.index') }}" class="admin-btn admin-btn-primary">Alle meldingen</a>
        </div>
        <ul>
            @forelse ($latestActivityReports as $report)
                <li class="admin-row px-5 py-3">
                    <span class="block text-[13px] font-bold">{{ $report->activity->title }}</span>
                    <span class="admin-muted block text-[11px]">
                        Gemeld door {{ $report->reporter->username }} ·
                        {{ \App\Models\ActivityReport::REASONS[$report->reason] ?? $report->reason }}
                    </span>
                </li>
            @empty
                <li class="admin-muted px-5 pb-5 text-[12px]">Er zijn geen openstaande meldingen.</li>
            @endforelse
        </ul>
    </section>

    {{-- Grafieken: activiteit over de afgelopen tijd. --}}
    <div class="mb-8 grid gap-6 lg:grid-cols-2">
        @include('admin::partials.bar-chart', [
            'id' => 'chart-active-users',
            'title' => 'Actieve gebruikers per dag',
            'subtitle' => 'Unieke gebruikers die iets deden · laatste 30 dagen',
            'points' => $activeUsersPerDay,
            'unit' => ['actieve gebruiker', 'actieve gebruikers'],
            'every' => 7,
        ])
        @include('admin::partials.bar-chart', [
            'id' => 'chart-completions',
            'title' => 'Voltooide challenges per week',
            'subtitle' => 'Maandag t/m zondag · laatste 12 weken',
            'points' => $completionsPerWeek,
            'unit' => ['voltooide challenge', 'voltooide challenges'],
            'every' => 3,
        ])
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_1.4fr]">
        <section>
            <div class="mb-2.5 flex items-center justify-between px-0.5">
                <h2 class="admin-label">Nieuwste gebruikers</h2>
                <a href="{{ route('admin.users.index') }}" class="text-[12px] font-bold text-orange hover:underline">Alle gebruikers</a>
            </div>
            <ul class="admin-card overflow-hidden">
                @forelse ($latestUsers as $latestUser)
                    <li class="admin-row">
                        <a href="{{ route('admin.users.edit', $latestUser) }}" class="admin-card-hover flex items-center gap-3 px-5 py-4">
                            <span class="admin-avatar grid h-10 w-10 shrink-0 place-items-center rounded-full text-[13px] font-extrabold" aria-hidden="true">{{ $latestUser->initials() }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[13px] font-bold">{{ $latestUser->full_name }}</span>
                                <span class="admin-muted block truncate text-[11px] font-semibold">{{ $latestUser->username }} · {{ $latestUser->created_at?->format('d-m-Y') }}</span>
                            </span>
                            <svg class="admin-muted shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </a>
                    </li>
                @empty
                    <li class="admin-muted p-5 text-[12px]">Nog geen gebruikers.</li>
                @endforelse
            </ul>
        </section>

        <section>
            <div class="mb-2.5 flex items-center justify-between px-0.5">
                <h2 class="admin-label">Laatste logs</h2>
                <a href="{{ route('admin.logs.index') }}" class="text-[12px] font-bold text-orange hover:underline">Alle logs</a>
            </div>
            <ul class="admin-card overflow-hidden">
                @forelse ($latestLogs as $log)
                    @include('admin::partials.log-row', ['log' => $log])
                @empty
                    <li class="admin-muted p-5 text-[12px]">Nog geen logregels.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
