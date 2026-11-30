{{-- Ranglijst (vroeger pages/ranglijst/ranglijst.php). Alleen zichtbaar wanneer de gebruiker de ranglijst in de hoofdnavigatie kiest. --}}
@php
  $isFriendsCategory = $rankingCategory === 'vrienden';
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

  <nav
    class="leaderboard-category-tabs settings-card relative isolate mb-5 grid grid-cols-2 gap-1 rounded-full bg-white p-1.5 shadow-card"
    aria-label="Ranglijstcategorie"
    data-ranking-tabs
    data-active-category="{{ $isFriendsCategory ? 'vrienden' : 'algemeen' }}">
    <span class="leaderboard-category-indicator" data-ranking-indicator aria-hidden="true"></span>
    <a
      id="ranglijst-tab-algemeen"
      href="{{ route('home', ['screen' => 'ranglijst', 'category' => 'algemeen']) }}"
      data-ranking-tab="algemeen"
      aria-controls="ranglijst-panel-algemeen"
      @class([
        'relative z-10 rounded-full px-3 py-2.5 text-center text-sm font-bold transition',
        'text-white' => ! $isFriendsCategory,
        'text-muted hover:bg-app-bg' => $isFriendsCategory,
      ])
      @if (! $isFriendsCategory) aria-current="page" @endif>
      Algemeen
    </a>
    <a
      id="ranglijst-tab-vrienden"
      href="{{ route('home', ['screen' => 'ranglijst', 'category' => 'vrienden']) }}"
      data-ranking-tab="vrienden"
      aria-controls="ranglijst-panel-vrienden"
      @class([
        'relative z-10 rounded-full px-3 py-2.5 text-center text-sm font-bold transition',
        'text-white' => $isFriendsCategory,
        'text-muted hover:bg-app-bg' => ! $isFriendsCategory,
      ])
      @if ($isFriendsCategory) aria-current="page" @endif
      data-tour="ranglijst-vrienden">
      Vrienden
    </a>
  </nav>

  <div class="leaderboard-category-panels" data-ranking-panels>
    <section
      id="ranglijst-panel-algemeen"
      data-ranking-panel="algemeen"
      aria-labelledby="ranglijst-tab-algemeen"
      aria-hidden="{{ $isFriendsCategory ? 'true' : 'false' }}"
      @if ($isFriendsCategory) hidden @endif>
      @include('leaderboard.partials.rankings', [
        'rankings' => $rankings,
        'category' => 'algemeen',
        'isActiveCategory' => ! $isFriendsCategory,
      ])
    </section>

    <section
      id="ranglijst-panel-vrienden"
      data-ranking-panel="vrienden"
      aria-labelledby="ranglijst-tab-vrienden"
      aria-hidden="{{ $isFriendsCategory ? 'false' : 'true' }}"
      @if (! $isFriendsCategory) hidden @endif>
      @if ($friendRankings->count() <= 1)
        <section class="settings-card rounded-[22px] bg-white p-5 text-center shadow-card">
          <p class="text-sm font-semibold text-muted">
            Voeg vrienden toe om te zien wie van jullie de meeste XP heeft.
          </p>
          <a
            href="{{ route('friends.index') }}"
            class="mt-3 inline-flex items-center justify-center rounded-xl bg-orange px-4 py-2.5 text-sm font-bold text-white transition hover:brightness-95 active:scale-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange">
            Vrienden toevoegen
          </a>
        </section>
      @else
        <div class="mb-4 flex justify-end">
          <a
            href="{{ route('friends.index') }}"
            class="settings-card inline-flex items-center gap-2 rounded-full bg-white px-3 py-2 text-xs font-bold text-orange shadow-card transition hover:brightness-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange">
            Vrienden beheren
            @if ($friendRequestCount > 0)
              <span class="grid h-5 min-w-5 place-items-center rounded-full bg-orange px-1 text-[10px] font-extrabold text-white" aria-label="{{ $friendRequestCount }} openstaande {{ $friendRequestCount === 1 ? 'verzoek' : 'verzoeken' }}">
                {{ $friendRequestCount }}
              </span>
            @endif
          </a>
        </div>
        @include('leaderboard.partials.rankings', [
          'rankings' => $friendRankings,
          'category' => 'vrienden',
          'isActiveCategory' => $isFriendsCategory,
        ])
      @endif
    </section>
  </div>
</main>
