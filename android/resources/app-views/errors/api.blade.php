{{-- De API gaf een fout of was niet bereikbaar (zie bootstrap/app.php). --}}
@extends('layouts.app')

@section('title', 'Geen verbinding | UpMove')

@section('body')
<main class="flex min-h-dvh flex-col items-center justify-center bg-app-bg px-4 pb-[max(2rem,env(safe-area-inset-bottom))] pt-[max(2rem,env(safe-area-inset-top))] text-ink">
    <section class="settings-card w-full max-w-[400px] rounded-[24px] bg-surface px-6 pb-7 pt-8 text-center shadow-card" role="alert">
        <h1 class="text-[20px] font-extrabold tracking-tight">Even geen verbinding</h1>
        <p class="mt-2 text-[13px] text-muted">{{ $message }}</p>

        <a href="{{ url()->current() }}" class="mt-6 flex h-12 w-full items-center justify-center rounded-[14px] bg-orange text-[14px] font-bold text-white transition hover:brightness-95 active:scale-[0.99]">Opnieuw proberen</a>
    </section>
</main>
@endsection
