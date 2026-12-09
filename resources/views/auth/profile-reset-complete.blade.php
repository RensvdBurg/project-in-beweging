@extends('layouts.app')

@section('title', 'Gegevens bijgewerkt | UpMove')

@section('body')
<main class="auth-page relative flex min-h-dvh flex-col items-center justify-center overflow-hidden bg-[#f4f7f6] px-4 pb-[max(2rem,env(safe-area-inset-bottom))] pt-[max(2rem,env(safe-area-inset-top))] text-[#1f2a28] sm:py-12">
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <span class="absolute -right-32 -top-36 h-[26rem] w-[26rem] rounded-full bg-[#dcefe9] opacity-70 blur-3xl"></span>
        <span class="absolute -bottom-40 -left-36 h-[25rem] w-[25rem] rounded-full bg-[#f9e9df] opacity-60 blur-3xl"></span>
    </div>

    <div class="relative z-10 w-full max-w-[400px]">
        <section class="rounded-[24px] border border-[#e6ece9] bg-white/95 px-6 pb-7 pt-8 text-center shadow-[0_24px_70px_rgba(16,54,46,0.12)] backdrop-blur sm:px-8">
            <span class="mx-auto mb-4 grid h-12 w-12 place-items-center rounded-full bg-[#e8faf7] text-[#18796f]" aria-hidden="true">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6" /></svg>
            </span>
            <h1 class="text-[22px] font-extrabold tracking-tight">Je gegevens zijn bijgewerkt</h1>
            <p class="mt-2 text-[13px] leading-relaxed text-[#66736f]">Je profiel en wachtwoord zijn opgeslagen.</p>
            <a href="{{ auth()->check() ? route('home') : route('login') }}" class="mt-6 flex h-12 w-full items-center justify-center rounded-[14px] bg-primary text-[14px] font-bold text-white">
                {{ auth()->check() ? 'Naar de app' : 'Naar aanmelden' }}
            </a>
        </section>
    </div>
</main>
@endsection
