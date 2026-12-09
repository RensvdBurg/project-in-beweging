{{--
    Tijdelijk startscherm van de app: laat zien dat inloggen via de API werkt.
    Wordt vervangen door het echte home-scherm van de site zodra daar een API voor is.
--}}
@extends('layouts.app')

@section('title', 'Home | UpMove')

@section('body')
<main class="flex min-h-dvh flex-col items-center justify-center bg-app-bg px-4 pb-[max(2rem,env(safe-area-inset-bottom))] pt-[max(2rem,env(safe-area-inset-top))] text-ink">
    <section class="settings-card w-full max-w-[400px] rounded-[24px] bg-surface px-6 pb-7 pt-8 shadow-card" aria-labelledby="homeTitle">
        <div class="mb-5 flex items-center gap-3">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-orange text-[16px] font-bold text-white" aria-hidden="true">{{ $user['initials'] }}</span>
            <div class="min-w-0">
                <h1 id="homeTitle" class="truncate text-[20px] font-extrabold tracking-tight">Hoi {{ $user['full_name'] }}</h1>
                <p class="truncate text-[13px] text-muted">{{ '@'.$user['username'] }}</p>
            </div>
        </div>

        <dl class="grid grid-cols-2 gap-3">
            <div class="rounded-[16px] bg-orange-soft px-4 py-3">
                <dt class="text-[12px] font-semibold text-muted">Totaal XP</dt>
                <dd class="text-[22px] font-extrabold">{{ $user['xp'] }}</dd>
            </div>
            <div class="rounded-[16px] bg-teal-soft px-4 py-3">
                <dt class="text-[12px] font-semibold text-muted">Ranglijst</dt>
                <dd class="text-[22px] font-extrabold">#{{ $user['rank'] }}</dd>
            </div>
        </dl>

        <p class="mt-5 text-[13px] text-muted">De app is in aanbouw. Binnenkort vind je hier je challenges, activiteiten en vrienden.</p>

        <form method="post" action="{{ route('logout') }}" class="mt-6">
            @csrf
            <button type="submit" class="flex h-12 w-full cursor-pointer items-center justify-center rounded-[14px] bg-ink text-[14px] font-bold text-white transition hover:brightness-110 active:scale-[0.99]">Uitloggen</button>
        </form>
    </section>
</main>
@endsection
