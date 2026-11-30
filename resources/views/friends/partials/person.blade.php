{{-- Eén persoon in een vriendenlijst; klikken opent het profiel. Verwacht $person, optioneel $showXp. --}}
<a
    href="{{ route('profile.show', ['user' => $person, 'from' => 'vrienden']) }}"
    class="flex min-w-0 flex-1 items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-orange"
    aria-label="Bekijk het profiel van {{ $person->full_name }}">
    <span class="leaderboard-avatar" aria-hidden="true">{{ $person->initials() }}</span>
    <span class="min-w-0 flex-1">
        <span class="block truncate text-[13px] font-bold">{{ $person->full_name }}</span>
        <span class="settings-description block truncate text-[11px] text-[#656c77]">
            {{ '@'.$person->username }}@if ($showXp ?? false) · {{ (int) $person->xp }} XP @endif
        </span>
    </span>
</a>
