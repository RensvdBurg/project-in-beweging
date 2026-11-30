{{-- Ranglijst (vroeger pages/ranglijst/ranglijst.php). Alleen zichtbaar wanneer de gebruiker de ranglijst in de hoofdnavigatie kiest. --}}
@php
  // Plaats de tweede gebruiker links, de eerste in het midden en de derde rechts.
  $podiumLayout = match ($rankings->count()) {
    1 => 'leaderboard-podium--single',
    2 => 'leaderboard-podium--two',
    default => '',
  };
@endphp
<main
  @class([
    'screen mx-auto min-h-dvh w-full max-w-lg overflow-y-auto px-4 pb-28 pt-[max(1rem,env(safe-area-inset-top))] sm:px-6',
    'hidden' => $screen !== 'ranglijst',
  ])
  id="screen-ranglijst">
  <header class="mb-5 pt-2">
    <p class="mb-1 text-sm font-bold text-orange">Samen in beweging</p>
    <h1 class="text-2xl font-extrabold tracking-tight">Ranglijst</h1>
    <p class="mt-1 text-sm text-muted">Bekijk wie de meeste XP heeft verdiend.</p>
  </header>

  @if ($rankings->isEmpty())
    <p class="rounded-[18px] bg-surface p-4 text-sm font-semibold text-muted shadow-card">
      Er staan nog geen deelnemers op de ranglijst.
    </p>
  @else
    <section class="leaderboard-podium {{ $podiumLayout }}" aria-label="Top drie" data-tour="ranglijst-podium">
      @foreach ([1 => 2, 0 => 1, 2 => 3] as $podiumIndex => $rank)
        @isset($rankings[$podiumIndex])
          @php
            $podiumUser = $rankings[$podiumIndex];
          @endphp
          <a
            href="{{ route('profile.show', $podiumUser) }}"
            class="leaderboard-podium-card leaderboard-podium-card--{{ $rank }}"
            data-reveal-rank="{{ $rank }}"
            aria-label="Bekijk het profiel van {{ $podiumUser->full_name }}">
            <span class="leaderboard-podium-rank" aria-label="Positie {{ $rank }}">#{{ $rank }}</span>
            <span class="leaderboard-podium-avatar" aria-hidden="true">
              {{ $podiumUser->initials() }}
            </span>
            <span class="leaderboard-podium-name">
              {{ $podiumUser->full_name }}
            </span>
            <span class="leaderboard-podium-username">
              {{ '@'.$podiumUser->username }}
            </span>
            <span class="leaderboard-xp">
              {{ (int) $podiumUser->xp }} XP
            </span>
          </a>
        @endisset
      @endforeach
    </section>

    {{-- Het podium bevat posities 1-3; deze genummerde lijst toont de resterende posities. --}}
    <section class="rounded-[22px] bg-surface p-4 shadow-card sm:p-5" aria-labelledby="rankingTitle">
      <h2 id="rankingTitle" class="mb-4 text-lg font-extrabold tracking-tight" data-tour="ranglijst-top10">Top 10</h2>
      @if ($rankings->count() > 3)
        <ol class="space-y-2">
          @foreach ($rankings->slice(3, 7)->values() as $index => $rankedUser)
            @php
              $rank = $index + 4;
              $isCurrentUser = $rankedUser->id === $user->id;
            @endphp
            <li data-reveal-rank="{{ $rank }}">
              <a
                href="{{ route('profile.show', $rankedUser) }}"
                class="leaderboard-user-link flex items-center gap-3 rounded-2xl px-3 py-3 {{ $isCurrentUser ? 'bg-orange-soft' : 'bg-app-bg/60' }}"
                aria-label="Bekijk het profiel van {{ $rankedUser->full_name }}">
                <span class="leaderboard-rank" role="img" aria-label="Positie {{ $rank }}">
                  {{ $rank }}
                </span>
                <span class="leaderboard-avatar" aria-hidden="true">
                  {{ $rankedUser->initials() }}
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block truncate text-sm font-bold">
                    {{ $rankedUser->full_name }}
                    @if ($isCurrentUser)
                      <span class="text-orange">(jij)</span>
                    @endif
                  </span>
                  <span class="block truncate text-xs text-muted">
                    {{ '@'.$rankedUser->username }}
                  </span>
                </span>
                <span class="leaderboard-xp shrink-0">
                  {{ (int) $rankedUser->xp }} XP
                </span>
              </a>
            </li>
          @endforeach
        </ol>
      @else
        <p class="text-sm text-muted">De overige plekken vullen zich zodra er meer deelnemers zijn.</p>
      @endif
    </section>

    {{-- Toon de eigen positie apart als de ingelogde gebruiker buiten de top 10 valt. --}}
    @if ($currentUserRank > $rankings->count())
      <section class="leaderboard-your-rank" aria-label="Jouw positie" data-reveal-rank="0" data-tour="ranglijst-positie">
        <div class="min-w-0 flex-1">
          <p class="text-xs font-bold uppercase tracking-wide text-orange">Jouw positie</p>
          <p class="truncate text-base font-extrabold">
            {{ $user->full_name }}
            <span class="text-sm font-semibold text-muted">
              {{ '@'.$user->username }}
            </span>
          </p>
          <p class="mt-0.5 text-xs text-muted">Je staat buiten de top 10</p>
        </div>
        <span class="leaderboard-your-rank-number">#{{ $currentUserRank }}</span>
        <span class="leaderboard-xp">{{ (int) $user->xp }} XP</span>
      </section>
    @endif
  @endif

  {{-- Vriendenranglijst: jij en je vrienden (App\Services\FriendService::leaderboard). --}}
  <section class="mt-6 rounded-[22px] bg-surface p-4 shadow-card sm:p-5" aria-labelledby="friends-ranking-title">
    <div class="mb-4 flex items-center justify-between gap-3" data-tour="ranglijst-vrienden">
      <h2 id="friends-ranking-title" class="scroll-mt-4 text-lg font-extrabold tracking-tight">Vriendenranglijst</h2>
      <a
        href="{{ route('friends.index') }}"
        class="relative inline-flex shrink-0 items-center gap-1.5 rounded-full bg-orange-soft px-3 py-1.5 text-xs font-bold text-orange transition hover:brightness-95 active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M16 20c-.4-2.6-2.6-4.5-6-4.5S4.4 17.4 4 20m6-7.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm6.5-6.8a3 3 0 0 1 0 5.6M20 19.5c-.2-1.7-1.1-3-2.6-3.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        Vrienden
        @if ($friendRequestCount > 0)
          <span class="grid h-5 min-w-5 place-items-center rounded-full bg-orange px-1 text-[10px] font-extrabold text-white" aria-label="{{ $friendRequestCount }} nieuwe {{ $friendRequestCount === 1 ? 'verzoek' : 'verzoeken' }}">
            {{ $friendRequestCount }}
          </span>
        @endif
      </a>
    </div>

    @if ($friendRankings->count() <= 1)
      <p class="text-sm text-muted">
        Voeg vrienden toe om te zien wie van jullie de meeste XP heeft.
      </p>
      <a
        href="{{ route('friends.index') }}"
        class="mt-3 inline-flex items-center justify-center rounded-xl bg-orange px-4 py-2.5 text-sm font-bold text-white transition hover:brightness-95 active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange">
        Vrienden toevoegen
      </a>
    @else
      <ol class="space-y-2">
        @foreach ($friendRankings as $index => $rankedFriend)
          @php
            $isCurrentUser = $rankedFriend->id === $user->id;
          @endphp
          <li>
            <a
              href="{{ route('profile.show', $rankedFriend) }}"
              class="leaderboard-user-link flex items-center gap-3 rounded-2xl px-3 py-3 {{ $isCurrentUser ? 'bg-orange-soft' : 'bg-app-bg/60' }}"
              aria-label="Bekijk het profiel van {{ $rankedFriend->full_name }}">
              <span class="leaderboard-rank" role="img" aria-label="Positie {{ $index + 1 }}">
                {{ $index + 1 }}
              </span>
              <span class="leaderboard-avatar" aria-hidden="true">
                {{ $rankedFriend->initials() }}
              </span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-bold">
                  {{ $rankedFriend->full_name }}
                  @if ($isCurrentUser)
                    <span class="text-orange">(jij)</span>
                  @endif
                </span>
                <span class="block truncate text-xs text-muted">
                  {{ '@'.$rankedFriend->username }}
                </span>
              </span>
              <span class="leaderboard-xp shrink-0">
                {{ (int) $rankedFriend->xp }} XP
              </span>
            </a>
          </li>
        @endforeach
      </ol>
    @endif
  </section>
</main>
