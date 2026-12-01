{{-- Leren (vroeger pages/learn/learn.php). Alleen zichtbaar wanneer de gebruiker Leren in de hoofdnavigatie kiest. --}}
<main
  @class([
    'screen mx-auto min-h-dvh w-full max-w-lg overflow-y-auto scroll-smooth px-4 pb-28 pt-[max(1rem,env(safe-area-inset-top))] motion-reduce:scroll-auto sm:px-6',
    'hidden' => $screen !== 'leren',
  ])
  id="screen-leren">
  <header class="mb-5 pt-2">
    <p class="mb-1 text-sm font-bold text-orange">Leren &amp; Groeien</p>
    <h1 class="text-2xl font-extrabold tracking-tight">Challenges</h1>
    <p class="mt-1 text-sm text-muted">Kies een challenge en ontdek wat je kunt doen.</p>
    @if ($challenges->isNotEmpty())
      <label class="sr-only" for="challenge-search">Zoek een challenge</label>
      <div class="relative mt-4" data-tour="leren-zoeken">
        <input id="challenge-search" type="search" autocomplete="off"
          placeholder="Zoek een challenge..."
          class="w-full rounded-[18px] border border-[#eceef2] bg-surface px-4 py-3 text-left text-sm font-medium shadow-card outline-none transition placeholder:text-muted focus-visible:border-orange focus-visible:ring-2 focus-visible:ring-orange/30">
      </div>
    @endif
  </header>

  @if ($challenges->isEmpty())
    <p class="rounded-[18px] bg-surface p-4 text-sm font-semibold text-muted shadow-card">
      Er zijn nog geen challenges beschikbaar.
    </p>
  @else
    <section id="challenge-carousel" aria-label="Challenges bladeren" tabindex="0">
      <ul class="min-h-[44rem] space-y-4" id="challenge-list">
      @foreach ($challenges as $index => $challenge)
        <li data-search="{{ implode(' ', [$challenge->title, $challenge->description_extra, $challenge->difficulty]) }}" @if ($index === 0) data-tour="leren-challenge" @endif>
          <a href="{{ route('challenges.show', $challenge) }}"
            class="flex items-center gap-4 rounded-[20px] bg-surface p-3 shadow-card transition hover:-translate-y-0.5 hover:shadow-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange">
            @if (! empty($challenge->img))
              <img src="{{ $challenge->imageUrl(320) }}"
                alt=""
                class="h-20 w-20 shrink-0 rounded-[14px] object-cover"
                width="80"
                height="80"
                loading="{{ $index < 3 ? 'eager' : 'lazy' }}"
                decoding="async"
                @if ($index === 0) fetchpriority="high" @endif>
            @else
              <span
                class="grid h-20 w-20 shrink-0 place-items-center rounded-[14px] bg-orange-soft text-orange"
                aria-hidden="true">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none">
                  <circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.8" />
                  <path d="M10 8.5v7l6-3.5-6-3.5z" fill="currentColor" />
                </svg>
              </span>
            @endif

            <span class="min-w-0 flex-1">
              <span class="mb-1 block text-xs font-bold uppercase tracking-wide text-orange">
                {{ $challenge->difficulty }}
              </span>
              <span class="block truncate text-base font-extrabold tracking-tight">
                {{ $challenge->title }}
              </span>
              <span class="mt-1 block text-xs font-medium text-muted">
                {{ (int) $challenge->kcal_burned }} kcal
                <span aria-hidden="true">•</span>
                {{ (int) $challenge->xp_reward }} XP
              </span>
            </span>

            <svg class="shrink-0 text-muted" width="20" height="20" viewBox="0 0 24 24" fill="none"
              aria-hidden="true">
              <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                stroke-linejoin="round" />
            </svg>
          </a>
        </li>
      @endforeach
      </ul>
      <nav class="mt-5 flex items-center justify-center gap-2" id="challenge-pagination" aria-label="Challengepagina's" hidden>
        <div id="challenge-page-dots"></div>
        <span class="sr-only" id="challenge-page-status" aria-live="polite" aria-atomic="true"></span>
      </nav>
      <p class="mt-4 rounded-[18px] bg-surface p-4 text-sm font-semibold text-muted shadow-card" id="challenge-search-empty" hidden>
        Geen challenges gevonden. Probeer een andere zoekterm.
      </p>
    </section>
  @endif
</main>
