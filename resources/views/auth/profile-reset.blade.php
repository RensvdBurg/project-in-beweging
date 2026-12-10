@extends('layouts.app')

@section('title', $user ? 'Gegevens aanpassen | UpMove' : 'Resetlink verlopen | UpMove')

@section('body')
<main class="auth-page relative flex min-h-dvh flex-col items-center justify-center overflow-hidden bg-[#f4f7f6] px-4 pb-[max(2rem,env(safe-area-inset-bottom))] pt-[max(2rem,env(safe-area-inset-top))] text-[#1f2a28] sm:py-12">
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <span class="absolute -right-32 -top-36 h-[26rem] w-[26rem] rounded-full bg-[#dcefe9] opacity-70 blur-3xl"></span>
        <span class="absolute -bottom-40 -left-36 h-[25rem] w-[25rem] rounded-full bg-[#f9e9df] opacity-60 blur-3xl"></span>
    </div>

    <div class="relative z-10 w-full max-w-[440px]">
        <div class="mb-6 flex items-center justify-center gap-3">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#17685b] shadow-[0_8px_20px_rgba(23,104,91,0.22)]" aria-hidden="true">
                <svg class="h-6 w-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z" /></svg>
            </span>
            <span class="text-2xl font-extrabold tracking-tight">UpMove</span>
        </div>

        <section class="rounded-[24px] border border-[#e6ece9] bg-white/95 px-6 pb-7 pt-8 shadow-[0_24px_70px_rgba(16,54,46,0.12)] backdrop-blur sm:px-8">
            @if ($user)
                @php
                    $labelClass = 'mb-1.5 block text-[12px] font-semibold text-[#3d4a47]';
                    $inputClass = 'h-12 w-full rounded-[14px] border border-[#dfe6e3] bg-white px-4 text-[14px] font-medium text-[#1f2a28] outline-none transition placeholder:font-normal placeholder:text-[#8a9592] hover:border-[#c9d4d0] focus:border-[#17685b] focus-visible:ring-4 focus-visible:ring-[#17685b]/12';
                @endphp
                <header class="mb-6">
                    <h1 class="text-[22px] font-extrabold tracking-tight">Je gegevens aanpassen</h1>
                    <p class="mt-1 text-[13px] text-[#66736f]">Pas je profiel aan en kies een nieuw wachtwoord.</p>
                </header>

                @if ($errors->any())
                    <p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-[12px] font-semibold text-red-600" role="alert">Controleer de gemarkeerde velden.</p>
                @endif

                <form method="post" action="{{ route('profile-reset.update', $token) }}" class="flex flex-col gap-4">
                    @csrf
                    <label>
                        <span class="{{ $labelClass }}">Naam</span>
                        <input name="full_name" value="{{ old('full_name', $user->full_name) }}" maxlength="150" autocomplete="name" required class="{{ $inputClass }}" @if ($errors->has('full_name')) aria-invalid="true" @endif>
                        @error('full_name')<span class="mt-1 block text-[11px] font-semibold text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        <span class="{{ $labelClass }}">Gebruikersnaam</span>
                        <input name="username" value="{{ old('username', $user->username) }}" minlength="3" maxlength="30" pattern="[A-Za-z0-9_.\-]{3,30}" autocomplete="username" autocapitalize="none" spellcheck="false" required class="{{ $inputClass }}" @if ($errors->has('username')) aria-invalid="true" @endif>
                        @error('username')<span class="mt-1 block text-[11px] font-semibold text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        <span class="{{ $labelClass }}">E-mailadres</span>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="254" autocomplete="email" required class="{{ $inputClass }}" @if ($errors->has('email')) aria-invalid="true" @endif>
                        @error('email')<span class="mt-1 block text-[11px] font-semibold text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        <span class="{{ $labelClass }}">Geboortedatum</span>
                        <input type="date" name="birth_date" value="{{ old('birth_date', $user->birth_date?->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $inputClass }}" @if ($errors->has('birth_date')) aria-invalid="true" @endif>
                        @error('birth_date')<span class="mt-1 block text-[11px] font-semibold text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        <span class="{{ $labelClass }}">Over mij</span>
                        <textarea name="about_me" rows="3" maxlength="500" class="{{ $inputClass }} h-auto py-3" @if ($errors->has('about_me')) aria-invalid="true" @endif>{{ old('about_me', $user->about_me) }}</textarea>
                        @error('about_me')<span class="mt-1 block text-[11px] font-semibold text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        <span class="{{ $labelClass }}">Nieuw wachtwoord</span>
                        <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required class="{{ $inputClass }}" @if ($errors->has('password')) aria-invalid="true" @endif>
                        @error('password')<span class="mt-1 block text-[11px] font-semibold text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label>
                        <span class="{{ $labelClass }}">Nieuw wachtwoord bevestigen</span>
                        <input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required class="{{ $inputClass }}" @if ($errors->has('confirm_password')) aria-invalid="true" @endif>
                        @error('confirm_password')<span class="mt-1 block text-[11px] font-semibold text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <button type="submit" class="mt-2 flex h-12 w-full items-center justify-center rounded-[14px] bg-primary text-[14px] font-bold text-white shadow-[0_8px_20px_rgba(255,107,74,0.28)] transition hover:brightness-95 active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Gegevens opslaan</button>
                </form>
            @else
                <h1 class="text-[22px] font-extrabold tracking-tight">Deze link werkt niet meer</h1>
                <p class="mt-2 text-[13px] leading-relaxed text-[#66736f]">De link is verlopen, al gebruikt of ongeldig. Vraag de beheerder om een nieuwe link.</p>
                <a href="{{ route('login') }}" class="mt-6 flex h-12 w-full items-center justify-center rounded-[14px] bg-primary text-[14px] font-bold text-white">Naar aanmelden</a>
            @endif
        </section>
    </div>
</main>
@endsection
