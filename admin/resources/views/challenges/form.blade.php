@extends('admin::layout')

@php $editing = $challenge->exists; @endphp

@section('title', ($editing ? 'Challenge bewerken' : 'Challenge toevoegen').' | Admin | UpMove')
@section('back', route('admin.challenges.index'))
@section('heading', $editing ? 'Challenge bewerken' : 'Nieuwe challenge')
@section('subheading', $editing ? '#'.$challenge->id.' · '.$challenge->title : 'Voeg een beweegopdracht toe aan "Leren"')

@section('content')
    @if ($errors->any())
        <p class="mb-5 rounded-xl bg-red-50 px-4 py-3 text-[12px] font-semibold text-red-600" role="alert">Controleer de gemarkeerde velden.</p>
    @endif

    <form method="post" action="{{ $editing ? route('admin.challenges.update', $challenge) : route('admin.challenges.store') }}" class="max-w-2xl">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <h2 class="admin-label mb-2.5 px-0.5">Inhoud</h2>
        <section class="admin-card mb-6 overflow-hidden">
            @include('admin::partials.field', ['name' => 'title', 'label' => 'Titel', 'value' => $challenge->title, 'extraAttributes' => 'maxlength="255" required'])
            <div class="admin-divider mx-5 border-t"></div>
            @include('admin::partials.field', [
                'name' => 'description_extra',
                'label' => 'Beschrijving',
                'textarea' => true,
                'rows' => 5,
                'value' => $challenge->description_extra,
                'hint' => 'Wordt getoond op de pagina "Wat is dit?" van de challenge.',
                'extraAttributes' => 'maxlength="5000"',
            ])
        </section>

        <h2 class="admin-label mb-2.5 px-0.5">Afbeelding</h2>
        <section class="admin-card mb-6 overflow-hidden">
            <div class="flex items-start gap-2">
                <div class="min-w-0 flex-1">
                    @include('admin::partials.field', [
                        'name' => 'img',
                        'label' => 'Pad of URL',
                        'value' => $challenge->img,
                        'hint' => 'Een bestand in public/ (bijv. images/challenges/foto.jpg) of een https-URL.',
                        'extraAttributes' => 'maxlength="2048" required data-image-preview="challenge-image-preview" data-asset-base="'.e(asset('')).'"',
                    ])
                </div>
                <img
                    id="challenge-image-preview"
                    src="{{ $challenge->img ? $challenge->imageUrl(160) : '' }}"
                    alt="Voorbeeld van de afbeelding"
                    @class(['mr-5 mt-5 h-24 w-24 shrink-0 rounded-xl bg-[#f4f6f8] object-cover', 'hidden' => ! $challenge->img])>
            </div>
        </section>

        <h2 class="admin-label mb-2.5 px-0.5">Details</h2>
        <section class="admin-card mb-6 overflow-hidden">
            <div class="grid sm:grid-cols-3">
                @php
                    $difficultyError = $errors->first('difficulty');
                    $selectedDifficulty = old('difficulty', $challenge->difficulty);
                @endphp
                <label class="block p-5" for="field-difficulty">
                    <span class="admin-label mb-2 block">Moeilijkheid</span>
                    <select
                        id="field-difficulty"
                        name="difficulty"
                        required
                        @if ($difficultyError) aria-invalid="true" aria-describedby="field-difficulty-error" @endif
                        class="admin-input">
                        @foreach ($difficulties as $difficulty)
                            <option value="{{ $difficulty }}" @selected($selectedDifficulty === $difficulty)>{{ $difficulty }}</option>
                        @endforeach
                    </select>
                    @if ($difficultyError)
                        <span id="field-difficulty-error" class="mt-1.5 block text-[11px] font-semibold text-red-600">{{ $difficultyError }}</span>
                    @endif
                </label>
                @include('admin::partials.field', ['name' => 'kcal_burned', 'label' => 'Kcal', 'type' => 'number', 'value' => $challenge->kcal_burned, 'extraAttributes' => 'min="0" max="10000" step="1" required'])
                @include('admin::partials.field', ['name' => 'xp_reward', 'label' => 'XP-beloning', 'type' => 'number', 'value' => $challenge->xp_reward, 'extraAttributes' => 'min="1" max="10000" step="1" required'])
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="admin-btn admin-btn-primary px-5 py-3">
                {{ $editing ? 'Wijzigingen opslaan' : 'Challenge toevoegen' }}
            </button>
        </div>
    </form>
@endsection
