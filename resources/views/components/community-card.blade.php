@props(['activity', 'openComments' => 0, 'commentError' => '', 'openReply' => 0, 'profileFrom' => 'home', 'showAllComments' => false])

@php
  // Reactiepaneel staat open na het plaatsen van een reactie (of bij een fout).
  $commentsOpen = $openComments === $activity->id;
  $commentsId = 'reacties-'.$activity->id;
@endphp

<article id="activiteit-{{ $activity->id }}" data-community-card data-profile-from="{{ $profileFrom }}" class="home-card-interactive account-surface relative scroll-mt-4 overflow-hidden rounded-[18px] bg-white shadow-[0_4px_14px_rgba(20,28,38,0.05)]">
  <span data-double-tap-heart class="community-double-tap-heart pointer-events-none absolute inset-0 z-10 grid place-items-center text-orange" aria-hidden="true">
    <svg class="h-20 w-20 drop-shadow-lg" viewBox="0 0 24 24" fill="currentColor">
      <path d="M12 20.5s-7.5-4.6-9.2-9.4C1.6 7.6 3.9 4 7.4 4c2 0 3.6 1.1 4.6 2.7C13 5.1 14.6 4 16.6 4c3.5 0 5.8 3.6 4.6 7.1-1.7 4.8-9.2 9.4-9.2 9.4z" />
    </svg>
  </span>
  @if ($activity->imageUrl() !== null)
    <div data-double-tap-like class="touch-manipulation select-none">
      <img
        src="{{ $activity->imageUrl() }}"
        alt="{{ $activity->title }}"
        class="h-56 w-full object-cover"
        loading="lazy">
    </div>
  @else
    <div data-double-tap-like class="account-avatar grid h-28 w-full place-items-center bg-orange-soft text-orange touch-manipulation">
      <svg width="32" height="32" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
      </svg>
    </div>
  @endif

  <div class="p-4">
    {{-- Like- en reactieknop --}}
    <div class="-ml-2 mb-2 flex items-center gap-1" data-tour="kaart-acties">
      <form method="post" action="{{ route('activities.like', $activity) }}" data-like-form>
        @csrf
        <button type="submit"
          class="flex cursor-pointer items-center gap-1.5 rounded-full px-2 py-1.5 text-[13px] font-bold transition active:scale-95 {{ $activity->liked_by_viewer ? 'text-orange' : 'settings-description text-[#5c616a]' }}"
          aria-pressed="{{ $activity->liked_by_viewer ? 'true' : 'false' }}"
          aria-label="{{ $activity->liked_by_viewer ? 'Vind ik niet meer leuk' : 'Vind ik leuk' }}">
          <svg class="community-like-heart" data-like-heart width="22" height="22" viewBox="0 0 24 24" fill="{{ $activity->liked_by_viewer ? 'currentColor' : 'none' }}" aria-hidden="true">
            <path d="M12 20.5s-7.5-4.6-9.2-9.4C1.6 7.6 3.9 4 7.4 4c2 0 3.6 1.1 4.6 2.7C13 5.1 14.6 4 16.6 4c3.5 0 5.8 3.6 4.6 7.1-1.7 4.8-9.2 9.4-9.2 9.4z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
          </svg>
          <span>{{ $activity->likes_count }}</span>
        </button>
      </form>

      <button type="button"
        class="settings-description flex cursor-pointer items-center gap-1.5 rounded-full px-2 py-1.5 text-[13px] font-bold text-[#5c616a] transition active:scale-95"
        data-comments-toggle
        aria-controls="{{ $commentsId }}"
        aria-expanded="{{ $commentsOpen ? 'true' : 'false' }}"
        aria-label="Reacties ({{ $activity->comments_count }})">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M20 12a8 8 0 0 1-11.6 7.1L4 20l.9-4.4A8 8 0 1 1 20 12z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
        </svg>
        <span>{{ $activity->comments_count }}</span>
      </button>
    </div>

    <div class="mb-1 flex items-center gap-2">
      <a
        href="{{ route('profile.show', ['user' => $activity->user, 'from' => $profileFrom]) }}"
        class="account-avatar grid h-7 w-7 shrink-0 place-items-center rounded-full bg-orange-soft text-[10px] font-extrabold text-orange focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange"
        aria-label="Bekijk het profiel van {{ $activity->user->username }}">
        {{ $activity->user->initials() }}
      </a>
      <a
        href="{{ route('profile.show', ['user' => $activity->user, 'from' => $profileFrom]) }}"
        class="text-[13px] font-extrabold tracking-tight text-orange underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange"
        aria-label="Bekijk het profiel van {{ $activity->user->username }}"
        data-tour="kaart-naam">{{ '@'.$activity->user->username }}</a>
    </div>
    <h3 class="mt-1 text-[15px] font-extrabold tracking-tight">{{ $activity->title }}</h3>
    <p class="settings-description mt-1 whitespace-pre-line text-[13px] leading-relaxed text-[#5c616a]">{{ $activity->description }}</p>
    <time datetime="{{ $activity->created_at->toIso8601String() }}" class="settings-description mt-2 block text-[11px] font-semibold text-[#656c77]">
      {{ $activity->created_at->locale('nl')->translatedFormat('j F Y') }}
    </time>

    @if ((int) session('activity_report_activity_id') === $activity->id)
      <p class="mt-3 rounded-xl bg-teal-soft px-3 py-2 text-[12px] font-semibold text-teal-text" role="status">{{ session('activity_report_notice') }}</p>
    @elseif ($activity->reported_by_viewer)
      <p class="settings-description mt-3 text-[11px] font-semibold">Je hebt deze activiteit gemeld.</p>
    @elseif ($activity->user_id !== auth()->id())
      <details class="mt-2">
        <summary class="w-fit cursor-pointer rounded-lg px-2 py-1 text-[11px] font-bold text-muted underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange">Activiteit melden</summary>
        <form method="post" action="{{ route('activities.report', $activity) }}" class="account-surface mt-2 space-y-3 rounded-xl bg-[#f4f6f8] p-3">
          @csrf
          <label class="block">
            <span class="settings-label mb-1.5 block text-[11px] font-semibold">Waarom meld je deze activiteit?</span>
            <select name="reason" required class="account-input w-full rounded-xl border border-[#e5e8ec] bg-white px-3 py-2.5 text-[12px] font-semibold outline-none focus:border-orange focus-visible:ring-2 focus-visible:ring-orange/30">
              @foreach (\App\Models\ActivityReport::REASONS as $reason => $label)
                <option value="{{ $reason }}">{{ $label }}</option>
              @endforeach
            </select>
          </label>
          <label class="block">
            <span class="settings-label mb-1.5 block text-[11px] font-semibold">Toelichting (optioneel)</span>
            <textarea name="details" rows="2" maxlength="500" class="account-input w-full resize-y rounded-xl border border-[#e5e8ec] bg-white px-3 py-2.5 text-[12px] font-semibold outline-none focus:border-orange focus-visible:ring-2 focus-visible:ring-orange/30"></textarea>
          </label>
          <button type="submit" class="cursor-pointer rounded-xl bg-orange px-3.5 py-2 text-[11px] font-bold text-white transition hover:brightness-95 active:scale-95">Melding versturen</button>
        </form>
      </details>
    @endif

    @if ($activity->comments->isNotEmpty())
      <div class="mt-3">
        <div class="settings-divider mb-3 h-px bg-[#eceef2]" aria-hidden="true"></div>
        <ul class="community-comments-scrollbar mb-3 max-h-60 space-y-2 overflow-y-auto overscroll-contain pr-1" data-community-comments data-expanded="{{ $showAllComments ? 'true' : 'false' }}">
          @foreach ($activity->comments as $comment)
            @php
              $replyPanelId = 'antwoord-'.$activity->id.'-'.$comment->id;
              $replyOpen = $openReply === $comment->id;
            @endphp
            <li class="space-y-1 text-[12px] leading-snug" data-community-comment data-comment-id="{{ $comment->id }}" @if (! $showAllComments && $loop->iteration > 2) hidden @endif>
              <div class="flex items-center gap-2">
                <a
                  href="{{ route('profile.show', ['user' => $comment->user, 'from' => $profileFrom]) }}"
                  class="account-avatar grid h-7 w-7 shrink-0 place-items-center rounded-full bg-orange-soft text-[10px] font-extrabold text-orange focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange"
                  aria-label="Bekijk het profiel van {{ $comment->user->username }}">
                  {{ $comment->user->initials() }}
                </a>
                <p class="min-w-0 flex-1 break-words">
                  <a
                    href="{{ route('profile.show', ['user' => $comment->user, 'from' => $profileFrom]) }}"
                    class="font-extrabold underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-orange">{{ '@'.$comment->user->username }}</a>
                  <span class="whitespace-pre-line text-ink">{{ $comment->body }}</span>
                  <time datetime="{{ $comment->created_at->toIso8601String() }}" class="settings-description ml-1 whitespace-nowrap text-[10px] text-[#656c77]">
                    · {{ $comment->created_at->locale('nl')->translatedFormat('j M Y') }}
                  </time>
                </p>
                <div class="flex shrink-0 items-center gap-1">
                  <form method="post" action="{{ route('comments.like', $comment) }}" data-comment-like-form>
                    @csrf
                    <button type="submit"
                      class="flex cursor-pointer items-center gap-1 rounded-full px-1.5 py-1 text-[11px] font-bold transition active:scale-95 {{ $comment->liked_by_viewer ? 'text-orange' : 'settings-description text-[#656c77]' }}"
                      aria-pressed="{{ $comment->liked_by_viewer ? 'true' : 'false' }}"
                      aria-label="{{ $comment->liked_by_viewer ? 'Vind ik deze reactie niet meer leuk' : 'Vind ik deze reactie leuk' }}">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="{{ $comment->liked_by_viewer ? 'currentColor' : 'none' }}" aria-hidden="true">
                        <path d="M12 20.5s-7.5-4.6-9.2-9.4C1.6 7.6 3.9 4 7.4 4c2 0 3.6 1.1 4.6 2.7C13 5.1 14.6 4 16.6 4c3.5 0 5.8 3.6 4.6 7.1-1.7 4.8-9.2 9.4-9.2 9.4z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
                      </svg>
                      <span>{{ $comment->likes_count }}</span>
                    </button>
                  </form>
                  @if ($comment->user_id === auth()->id())
                    <form method="post" action="{{ route('comments.destroy', $comment) }}" class="shrink-0">
                      @csrf
                      @method('DELETE')
                      <button type="submit"
                        class="settings-description -mr-1 -mt-0.5 grid h-6 w-6 cursor-pointer place-items-center rounded-full text-[#656c77] transition hover:bg-red-50 hover:text-red-600 active:scale-95"
                        aria-label="Reactie verwijderen" title="Reactie verwijderen">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                          <path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        </svg>
                      </button>
                    </form>
                  @endif
                </div>
              </div>

              @if ($comment->replies->isNotEmpty())
                <ul class="ml-9 space-y-2 border-l border-muted/30 pl-3">
                  @foreach ($comment->replies as $reply)
                    <li class="flex items-start gap-2" data-community-reply>
                      <a
                        href="{{ route('profile.show', ['user' => $reply->user, 'from' => $profileFrom]) }}"
                        class="account-avatar grid h-6 w-6 shrink-0 place-items-center rounded-full bg-orange-soft text-[9px] font-extrabold text-orange focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange"
                        aria-label="Bekijk het profiel van {{ $reply->user->username }}">
                        {{ $reply->user->initials() }}
                      </a>
                      <p class="min-w-0 flex-1 break-words">
                        <a
                          href="{{ route('profile.show', ['user' => $reply->user, 'from' => $profileFrom]) }}"
                          class="font-extrabold underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-orange">{{ '@'.$reply->user->username }}</a>
                        <span class="whitespace-pre-line text-ink">{{ $reply->body }}</span>
                        <time datetime="{{ $reply->created_at->toIso8601String() }}" class="settings-description ml-1 whitespace-nowrap text-[10px] text-[#656c77]">
                          · {{ $reply->created_at->locale('nl')->translatedFormat('j M Y') }}
                        </time>
                      </p>
                      <div class="flex shrink-0 items-center gap-1">
                        <form method="post" action="{{ route('comments.like', $reply) }}" data-comment-like-form>
                          @csrf
                          <button type="submit"
                            class="flex cursor-pointer items-center gap-1 rounded-full px-1 py-1 text-[10px] font-bold transition active:scale-95 {{ $reply->liked_by_viewer ? 'text-orange' : 'settings-description text-[#656c77]' }}"
                            aria-pressed="{{ $reply->liked_by_viewer ? 'true' : 'false' }}"
                            aria-label="{{ $reply->liked_by_viewer ? 'Vind ik dit antwoord niet meer leuk' : 'Vind ik dit antwoord leuk' }}">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="{{ $reply->liked_by_viewer ? 'currentColor' : 'none' }}" aria-hidden="true">
                              <path d="M12 20.5s-7.5-4.6-9.2-9.4C1.6 7.6 3.9 4 7.4 4c2 0 3.6 1.1 4.6 2.7C13 5.1 14.6 4 16.6 4c3.5 0 5.8 3.6 4.6 7.1-1.7 4.8-9.2 9.4-9.2 9.4z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
                            </svg>
                            <span>{{ $reply->likes_count }}</span>
                          </button>
                        </form>
                        @if ($reply->user_id === auth()->id())
                          <form method="post" action="{{ route('comments.destroy', $reply) }}" class="shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                              class="settings-description -mr-1 -mt-0.5 grid h-6 w-6 cursor-pointer place-items-center rounded-full text-[#656c77] transition hover:bg-red-50 hover:text-red-600 active:scale-95"
                              aria-label="Antwoord verwijderen" title="Antwoord verwijderen">
                              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                              </svg>
                            </button>
                          </form>
                        @endif
                      </div>
                    </li>
                  @endforeach
                </ul>
              @endif

              <button
                type="button"
                class="ml-9 cursor-pointer text-[11px] font-bold text-muted underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange"
                data-reply-toggle
                aria-controls="{{ $replyPanelId }}"
                aria-expanded="{{ $replyOpen ? 'true' : 'false' }}">Beantwoorden</button>

              <div id="{{ $replyPanelId }}" class="ml-9" @if (! $replyOpen) hidden @endif>
                <div class="pt-1">
                  @if ($replyOpen && $commentError !== '')
                    <p class="mb-2 rounded-xl bg-red-50 px-3 py-2 text-[12px] font-medium text-red-600" role="alert">{{ $commentError }}</p>
                  @endif
                  <form method="post" action="{{ route('activities.comment', $activity) }}" class="flex items-center gap-2" data-reply-comment-form>
                    @csrf
                    <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                    <input
                      type="text"
                      name="body"
                      value="{{ $replyOpen ? old('body') : '' }}"
                      maxlength="1000"
                      required
                      placeholder="Schrijf een antwoord…"
                      aria-label="Antwoord op de reactie van {{ $comment->user->username }}"
                      class="account-input min-w-0 flex-1 rounded-xl border border-[#e5e8ec] bg-white px-3 py-2 text-[12px] font-semibold outline-none transition placeholder:font-medium placeholder:text-[#8f96a0] focus:border-orange focus-visible:ring-2 focus-visible:ring-orange/30">
                    <button type="submit" class="shrink-0 cursor-pointer rounded-xl bg-orange px-3 py-2 text-[11px] font-bold text-white transition hover:brightness-95 active:scale-95">Plaats</button>
                  </form>
                </div>
              </div>
            </li>
          @endforeach
        </ul>

        @if ($activity->comments->count() > 2)
          <button type="button" class="mb-3 cursor-pointer text-[12px] font-bold text-orange underline-offset-2 hover:underline" data-comments-more aria-expanded="{{ $showAllComments ? 'true' : 'false' }}">
            {{ $showAllComments ? 'Zie minder' : 'Zie meer' }}
          </button>
        @endif
      </div>
    @endif

    {{-- Reactieveld open/dicht via resources/js/community.js --}}
    <div id="{{ $commentsId }}" @if (! $commentsOpen) hidden @endif>
      <div class="pt-3">
        @if ($activity->comments->isEmpty())
          <p class="settings-description mb-3 text-[12px] text-[#656c77]">Nog geen reacties. Wees de eerste!</p>
        @else
          <div class="settings-divider mb-3 h-px bg-[#eceef2]" aria-hidden="true"></div>
        @endif

        @if ($commentsOpen && $openReply === 0 && $commentError !== '')
          <p class="mb-2 rounded-xl bg-red-50 px-3 py-2 text-[12px] font-medium text-red-600" role="alert">{{ $commentError }}</p>
        @endif

        <form method="post" action="{{ route('activities.comment', $activity) }}" class="flex items-center gap-2" data-main-comment-form>
          @csrf
          <input
            type="text"
            name="body"
            value="{{ $commentsOpen ? old('body') : '' }}"
            maxlength="1000"
            required
            placeholder="Schrijf een reactie…"
            aria-label="Reactie op de activiteit van {{ $activity->user->username }}"
            class="account-input min-w-0 flex-1 rounded-xl border border-[#e5e8ec] bg-white px-3 py-2.5 text-[13px] font-semibold outline-none transition placeholder:font-medium placeholder:text-[#8f96a0] focus:border-orange focus-visible:ring-2 focus-visible:ring-orange/30">
          <button type="submit" class="shrink-0 cursor-pointer rounded-xl bg-orange px-4 py-2.5 text-[12px] font-bold text-white transition hover:brightness-95 active:scale-95">Plaats</button>
        </form>
      </div>
    </div>
  </div>
</article>
