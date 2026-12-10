@extends('admin::layout')

@php
    $editing = $user->exists;
    $isSelf = $editing && $user->is(auth()->user());
    $profileResetUrl = session('profile_reset_url');
@endphp

@section('title', ($editing ? 'Gebruiker bewerken' : 'Gebruiker aanmaken').' | Admin | UpMove')
@section('back', route('admin.users.index'))
@section('heading', $editing ? 'Gebruiker bewerken' : 'Nieuwe gebruiker')
@section('subheading', $editing ? $user->username.' · lid sinds '.$user->created_at?->format('d-m-Y') : 'Maak een account aan voor iemand anders')

@section('content')
    @if ($errors->any())
        <p class="mb-5 rounded-xl bg-red-50 px-4 py-3 text-[12px] font-semibold text-red-600" role="alert">Controleer de gemarkeerde velden.</p>
    @endif

    @if ($editing && $profileResetUrl)
        <section class="admin-card mb-6 p-5" aria-labelledby="profile-reset-title">
            <h2 id="profile-reset-title" class="text-[14px] font-extrabold">Resetlink voor de gebruiker</h2>
            <p class="admin-muted mt-1 text-[12px]">De link is tijdelijk geldig en kan maar één keer worden gebruikt. Deel hem rechtstreeks met {{ $user->username }}.</p>
            <input type="url" readonly value="{{ $profileResetUrl }}" aria-label="Profiel-resetlink" class="admin-input mt-3 select-all" onclick="this.select()">
        </section>
    @endif

    <form method="post" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-2xl">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <h2 class="admin-label mb-2.5 px-0.5">Account</h2>
        <section class="admin-card mb-6 overflow-hidden">
            @include('admin::partials.field', ['name' => 'full_name', 'label' => 'Naam', 'value' => $user->full_name, 'extraAttributes' => 'maxlength="150" required'.($editing ? ' disabled' : '')])
            <div class="admin-divider mx-5 border-t"></div>
            <div class="grid sm:grid-cols-2">
                @include('admin::partials.field', ['name' => 'username', 'label' => 'Gebruikersnaam', 'value' => $user->username, 'hint' => '3 tot 30 tekens: letters, cijfers, punt, streepje of underscore.', 'extraAttributes' => 'minlength="3" maxlength="30" pattern="[A-Za-z0-9_.\-]{3,30}" autocapitalize="none" spellcheck="false" required'.($editing ? ' disabled' : '')])
                @include('admin::partials.field', ['name' => 'email', 'label' => 'E-mailadres', 'type' => 'email', 'value' => $user->email, 'extraAttributes' => 'maxlength="254" required'.($editing ? ' disabled' : '')])
            </div>
            <div class="admin-divider mx-5 border-t"></div>
            @if ($editing)
                <p class="admin-muted px-5 py-4 text-[12px]">De gebruiker kan het wachtwoord zelf wijzigen via de resetlink.</p>
            @else
                @include('admin::partials.field', [
                    'name' => 'password',
                    'label' => 'Wachtwoord',
                    'type' => 'password',
                    'value' => '',
                    'hint' => 'Minimaal 8 en maximaal 72 tekens.',
                    'extraAttributes' => 'autocomplete="new-password" minlength="8" maxlength="72" required',
                ])
            @endif
        </section>

        <h2 class="admin-label mb-2.5 px-0.5">Profiel</h2>
        <section class="admin-card mb-6 overflow-hidden">
            <div class="grid sm:grid-cols-2">
                @include('admin::partials.field', ['name' => 'birth_date', 'label' => 'Geboortedatum', 'type' => 'date', 'value' => $user->birth_date?->toDateString(), 'extraAttributes' => 'max="'.now()->toDateString().'" required'.($editing ? ' disabled' : '')])
                @include('admin::partials.field', ['name' => 'xp', 'label' => 'XP', 'type' => 'number', 'value' => $user->xp ?? 0, 'extraAttributes' => 'min="0" max="10000000" step="1" required'.($editing ? ' disabled' : '')])
            </div>
            <div class="admin-divider mx-5 border-t"></div>
            @include('admin::partials.field', ['name' => 'about_me', 'label' => 'Over mij', 'textarea' => true, 'rows' => 3, 'value' => $user->about_me, 'extraAttributes' => 'maxlength="500"'.($editing ? ' disabled' : '')])
        </section>

        <h2 class="admin-label mb-2.5 px-0.5">Rechten</h2>
        <section class="admin-card mb-6 overflow-hidden">
            <label @class(['flex items-start gap-3 p-5', 'cursor-pointer' => ! $isSelf])>
                <input type="hidden" name="is_admin" value="0">
                <input type="checkbox" name="is_admin" value="1" class="mt-0.5 h-4 w-4 accent-orange" @checked(old('is_admin', $user->is_admin)) @disabled($isSelf)>
                <span>
                    <span class="block text-[13px] font-bold">Beheerder</span>
                    <span class="admin-muted block text-[12px]">
                        {{ $isSelf ? 'Je kunt je eigen beheerdersrechten niet weghalen.' : 'Mag dit admin-dashboard openen en alles beheren.' }}
                    </span>
                </span>
            </label>
        </section>

        <div class="flex justify-end">
            @if ($editing)
                <div class="flex flex-wrap justify-end gap-2">
                    <button type="submit" form="profile-reset-link-form" class="admin-btn admin-btn-secondary px-5 py-3">Resetlink aanmaken</button>
                    <button type="submit" class="admin-btn admin-btn-primary px-5 py-3">Beheer opslaan</button>
                </div>
            @else
                <button type="submit" class="admin-btn admin-btn-primary px-5 py-3">Gebruiker aanmaken</button>
            @endif
        </div>
    </form>

    @if ($editing)
        <form id="profile-reset-link-form" method="post" action="{{ route('admin.users.profile-reset-link', $user) }}">
            @csrf
        </form>
    @endif
@endsection
