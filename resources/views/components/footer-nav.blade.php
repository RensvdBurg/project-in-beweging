@php
  // Instellingen- en accountpagina activeren het item "Instellingen".
  $isSettingsPage = request()->routeIs('settings', 'account');

  // Openstaande vriendschapsverzoeken: rood bolletje op het bekericoon (Ranglijst).
  // Komt van App\Support\ViewGlobals (view composer op de site, app-brug in de app).
  $friendRequestBadge = (int) ($friendRequestBadge ?? 0);
  $friendRequestLabel = $friendRequestBadge === 1 ? '1 vriendschapsverzoek' : $friendRequestBadge.' vriendschapsverzoeken';

  $allowedScreens = ['home', 'ranglijst', 'leren', 'stats'];

  // Op een challengebeschrijving is "Leren" actief, op de statistiekenpagina "Statistieken".
  $isStatisticsPage = request()->routeIs('statistics');

  $currentScreen = match (true) {
    // Via "Wat is dit?" op home blijft Home actief.
    request()->routeIs('challenges.show') => request()->query('from') === 'home' ? 'home' : 'leren',
    // De vriendenpagina hoort bij de ranglijst.
    request()->routeIs('friends.*') => 'ranglijst',
    $isStatisticsPage => 'stats',
    default => request()->query('screen', 'home'),
  };

  if (! in_array($currentScreen, $allowedScreens, true)) {
    $currentScreen = 'home';
  }

  // Positie van de glazen "pil" achter het actieve icoon (0 = Home … 4 = Instellingen).
  $activeIndex = $isSettingsPage ? 4 : array_search($currentScreen, $allowedScreens, true);

  $footerItemClass = function (bool $active): string {
    $color = $active
      ? 'text-orange'
      : 'text-[#656c77]';

    return
      'nav-item relative z-10 flex h-12 items-center justify-center rounded-full ' .
      'transition active:scale-90 ' .
      $color;
  };
@endphp

{{--
  Zwevende navigatiebalk van glas (stijl in resources/css/app.css: .upmove-glass-nav).
  Alleen iconen; de naam staat in aria-label en voor schermlezers in de sr-only-tekst.
--}}
<nav
  class="upmove-footer upmove-glass-nav fixed bottom-[calc(0.75rem+env(safe-area-inset-bottom))] left-1/2 z-50 w-[calc(100%-2rem)] max-w-sm -translate-x-1/2"
  style="--active-index: {{ $activeIndex }}"
  aria-label="Hoofdnavigatie"
  data-tour="navigatie">
  <div class="relative grid grid-cols-5 p-1.5">

    <span class="upmove-glass-indicator" aria-hidden="true"></span>

    <!-- HOME -->
    <a
      href="{{ route('home', ['screen' => 'home']) }}"
      class="{{ $footerItemClass(! $isSettingsPage && $currentScreen === 'home') }}"
      data-screen="home"
      aria-label="Home"
      @if (! $isSettingsPage && $currentScreen === 'home') aria-current="page" @endif>
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path
          d="M3 10.5 12 3l9 7.5V21a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1v-10.5z"
          stroke="currentColor"
          stroke-width="1.9"
          stroke-linejoin="round" />
      </svg>
      <span class="sr-only">Home</span>
    </a>

    <!-- RANGLIJST -->
    <a
      href="{{ route('home', ['screen' => 'ranglijst']) }}"
      class="{{ $footerItemClass(! $isSettingsPage && $currentScreen === 'ranglijst') }}"
      data-screen="ranglijst"
      aria-label="{{ $friendRequestBadge > 0 ? 'Ranglijst, '.$friendRequestLabel : 'Ranglijst' }}"
      @if (! $isSettingsPage && $currentScreen === 'ranglijst') aria-current="page" @endif>
      <span class="relative">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path
            d="M8 4h8v5a4 4 0 0 1-8 0V4ZM8 6H4v2a4 4 0 0 0 4 4m8-6h4v2a4 4 0 0 1-4 4m-4 1v4m-4 3h8m-6-3h4v3"
            stroke="currentColor"
            stroke-width="1.9"
            stroke-linecap="round"
            stroke-linejoin="round" />
        </svg>
        @if ($friendRequestBadge > 0)
          <span class="upmove-nav-badge" aria-hidden="true">{{ $friendRequestBadge > 9 ? '9+' : $friendRequestBadge }}</span>
        @endif
      </span>
      <span class="sr-only">{{ $friendRequestBadge > 0 ? 'Ranglijst, '.$friendRequestLabel : 'Ranglijst' }}</span>
    </a>

    <!-- LEREN -->
    <a
      href="{{ route('home', ['screen' => 'leren']) }}"
      class="{{ $footerItemClass(! $isSettingsPage && $currentScreen === 'leren') }}"
      data-screen="leren"
      aria-label="Leren"
      @if (! $isSettingsPage && $currentScreen === 'leren') aria-current="page" @endif>
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path
          d="M4 5.5c2.2-1 4.3-1.2 6.5 0v13c-2.2-1.2-4.3-1-6.5 0v-13zm16 0c-2.2-1-4.3-1.2-6.5 0v13c2.2-1.2 4.3-1 6.5 0v-13z"
          stroke="currentColor"
          stroke-width="1.9"
          stroke-linejoin="round" />
      </svg>
      <span class="sr-only">Leren</span>
    </a>

    <!-- STATISTIEKEN -->
    <a
      href="{{ route('statistics') }}"
      class="{{ $footerItemClass(! $isSettingsPage && $currentScreen === 'stats') }}"
      data-screen="stats"
      aria-label="Statistieken"
      @if ($isStatisticsPage) aria-current="page" @endif>
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path
          d="M5 19V11M12 19V5M19 19v-7"
          stroke="currentColor"
          stroke-width="1.9"
          stroke-linecap="round" />
      </svg>
      <span class="sr-only">Statistieken</span>
    </a>

    <!-- INSTELLINGEN -->
    <a
      href="{{ route('settings') }}"
      class="{{ $footerItemClass($isSettingsPage) }}"
      aria-label="Instellingen"
      @if ($isSettingsPage) aria-current="page" @endif>
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.9" />
        <path
          d="M12 2.5v2.2
                       M12 19.3v2.2
                       M4.2 6.5l1.6 1.6
                       M18.2 15.9l1.6 1.6
                       M2.5 12h2.2
                       M19.3 12h2.2
                       M4.2 17.5l1.6-1.6
                       M18.2 8.1l1.6-1.6"
          stroke="currentColor"
          stroke-width="1.9"
          stroke-linecap="round" />
      </svg>
      <span class="sr-only">Instellingen</span>
    </a>

  </div>
</nav>
