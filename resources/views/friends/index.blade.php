{{-- Vrienden: zoeken en toevoegen, verzoeken en je vriendenlijst. Bereikbaar via de ranglijst. --}}
@extends('layouts.app', ['bodyClass' => 'min-h-dvh bg-[#f7f8fa] text-[#20242a] antialiased', 'scripts' => ['resources/js/friends.js', 'resources/js/footer-nav.js']])

@section('title', 'Vrienden | UpMove')

@php
    $rowClass = 'flex items-center gap-3 px-4 py-3';
    $cardClass = 'settings-card account-surface overflow-hidden rounded-[18px] bg-white shadow-[0_4px_14px_rgba(20,28,38,0.05)]';
    $labelClass = 'settings-label mb-2 px-0.5 text-[11px] font-extrabold uppercase tracking-wide text-[#5f6672]';
@endphp

@section('body')
    <div class="mx-auto flex min-h-dvh w-full max-w-lg flex-col">
        <main class="flex-1 overflow-y-auto px-4 pb-28 pt-[max(1rem,env(safe-area-inset-top))] sm:px-6">
            <header class="relative mb-6 flex min-h-11 items-center justify-center">
                <a
                    href="{{ route('home', ['screen' => 'ranglijst']) }}#friends-ranking-title"
                    class="settings-card absolute left-0 grid h-10 w-10 place-items-center rounded-full bg-white shadow-sm transition hover:bg-[#f4f6f8] active:scale-95 focus-visible:outline-2 focus-visible:outline-orange"
                    aria-label="Terug naar de ranglijst"
                    data-transition="back">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
                <h1 class="text-[17px] font-extrabold tracking-tight">Vrienden</h1>
            </header>

            @if ($statusMessage !== '')
                <p class="mb-4 rounded-xl bg-teal-soft px-4 py-3 text-[12px] font-semibold text-[#18796f]" role="status">{{ $statusMessage }}</p>
            @endif

            {{-- ZOEKEN EN TOEVOEGEN --}}
            <section class="mb-6" aria-labelledby="friends-search-title">
                <h2 id="friends-search-title" class="{{ $labelClass }}">Vrienden zoeken</h2>
                <form method="get" action="{{ route('friends.index') }}" class="flex gap-2" role="search" data-tour="vrienden-zoeken">
                    <label class="min-w-0 flex-1">
                        <span class="sr-only">Zoek op gebruikersnaam of naam</span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            minlength="2"
                            placeholder="Zoek op gebruikersnaam of naam"
                            autocapitalize="none"
                            spellcheck="false"
                            class="account-input block w-full rounded-xl border border-[#e5e8ec] bg-white px-3 py-2.5 text-[13px] font-semibold outline-none transition placeholder:text-[#8f96a0] focus:border-orange focus-visible:ring-2 focus-visible:ring-orange/30">
                    </label>
                    <button type="submit" class="rounded-xl bg-orange px-4 py-2.5 text-[12px] font-bold text-white transition hover:brightness-95 active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange">Zoeken</button>
                </form>

                @if ($search !== '')
                    <div class="mt-3">
                        @if (mb_strlen($search) < 2)
                            <p class="settings-description px-0.5 text-[12px] text-[#656c77]">Typ minimaal 2 tekens.</p>
                        @elseif ($results->isEmpty())
                            <p class="settings-description px-0.5 text-[12px] text-[#656c77]">Geen gebruikers gevonden voor "{{ $search }}".</p>
                        @else
                            <ul class="{{ $cardClass }}">
                                @foreach ($results as $result)
                                    <li class="{{ $rowClass }} @if (! $loop->first) border-t border-[#eceef2] @endif">
                                        @include('friends.partials.person', ['person' => $result])
                                        <x-friend-action :user="$result" :status="$resultStatuses[$result->id] ?? 'none'" />
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            </section>

            {{-- BINNENGEKOMEN VERZOEKEN --}}
            @if ($incoming->isNotEmpty())
                <section class="mb-6" aria-labelledby="friends-incoming-title">
                    <h2 id="friends-incoming-title" class="{{ $labelClass }}" data-tour="vrienden-verzoeken">Vriendschapsverzoeken ({{ $incoming->count() }})</h2>
                    <ul class="{{ $cardClass }}">
                        @foreach ($incoming as $person)
                            <li class="{{ $rowClass }} @if (! $loop->first) border-t border-[#eceef2] @endif">
                                @include('friends.partials.person', ['person' => $person])
                                <x-friend-action :user="$person" status="received" />
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- MIJN VRIENDEN --}}
            <section class="mb-6" aria-labelledby="friends-list-title">
                <h2 id="friends-list-title" class="{{ $labelClass }}" data-tour="vrienden-lijst">Mijn vrienden ({{ $friends->count() }})</h2>
                @if ($friends->isEmpty())
                    <p class="{{ $cardClass }} settings-description p-4 text-[12px] font-semibold text-[#656c77]">
                        Je hebt nog geen vrienden. Zoek hierboven op gebruikersnaam om iemand toe te voegen.
                    </p>
                @else
                    <ul class="{{ $cardClass }}">
                        @foreach ($friends as $person)
                            <li class="{{ $rowClass }} @if (! $loop->first) border-t border-[#eceef2] @endif">
                                @include('friends.partials.person', ['person' => $person, 'showXp' => true])
                                <x-friend-action :user="$person" status="friends" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- VERSTUURDE VERZOEKEN --}}
            @if ($outgoing->isNotEmpty())
                <section class="mb-6" aria-labelledby="friends-outgoing-title">
                    <h2 id="friends-outgoing-title" class="{{ $labelClass }}">Verstuurde verzoeken ({{ $outgoing->count() }})</h2>
                    <ul class="{{ $cardClass }}">
                        @foreach ($outgoing as $person)
                            <li class="{{ $rowClass }} @if (! $loop->first) border-t border-[#eceef2] @endif">
                                @include('friends.partials.person', ['person' => $person])
                                <x-friend-action :user="$person" status="sent" />
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </main>

        <x-footer-nav />
    </div>
@endsection
