@extends('admin::layout')

@php $editing = $announcement->exists; @endphp

@section('title', ($editing ? 'Mededeling bewerken' : 'Mededeling plaatsen').' | Admin | UpMove')
@section('back', route('admin.announcements.index'))
@section('heading', $editing ? 'Mededeling bewerken' : 'Nieuwe mededeling')
@section('subheading', 'Verschijnt bovenaan Home bij alle gebruikers')

@section('content')
    @if ($errors->any())
        <p class="mb-5 rounded-xl bg-red-50 px-4 py-3 text-[12px] font-semibold text-red-600" role="alert">Controleer de gemarkeerde velden.</p>
    @endif

    <form method="post" action="{{ $editing ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}" class="max-w-2xl">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <h2 class="admin-label mb-2.5 px-0.5">Bericht</h2>
        <section class="admin-card mb-6 overflow-hidden">
            @include('admin::partials.field', ['name' => 'title', 'label' => 'Titel (optioneel)', 'value' => $announcement->title, 'hint' => 'Bijvoorbeeld: Trap-challenge week!', 'extraAttributes' => 'maxlength="80" data-preview-title'])
            <div class="admin-divider mx-5 border-t"></div>
            @include('admin::partials.field', ['name' => 'message', 'label' => 'Bericht', 'textarea' => true, 'rows' => 3, 'value' => $announcement->message, 'hint' => 'Maximaal 300 tekens.', 'extraAttributes' => 'maxlength="300" required data-preview-message'])
        </section>

        <h2 class="admin-label mb-2.5 px-0.5">Zichtbaarheid</h2>
        <section class="admin-card mb-6 overflow-hidden">
            <label class="flex cursor-pointer items-start gap-3 p-5">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="mt-0.5 h-4 w-4 accent-orange" @checked(old('is_active', $announcement->is_active))>
                <span>
                    <span class="block text-[13px] font-bold">Tonen op Home</span>
                    <span class="admin-muted block text-[12px]">Zet uit om de mededeling te bewaren zonder dat iemand hem ziet.</span>
                </span>
            </label>
            <div class="admin-divider mx-5 border-t"></div>
            @include('admin::partials.field', [
                'name' => 'ends_at',
                'label' => 'Zichtbaar tot (optioneel)',
                'type' => 'datetime-local',
                'value' => $announcement->ends_at?->format('Y-m-d\TH:i'),
                'hint' => 'Leeg laten = blijft staan tot je hem uitzet.',
                'extraAttributes' => 'min="'.now()->format('Y-m-d\TH:i').'"',
            ])
        </section>

        {{-- Voorbeeld: zo ziet de mededeling eruit op Home (zelfde opmaak, bijgewerkt tijdens het typen). --}}
        <h2 class="admin-label mb-2.5 px-0.5">Voorbeeld op Home</h2>
        <div class="mb-6 flex items-start gap-3 rounded-[18px] border-[1.5px] border-[#ffd2c4] bg-orange-soft p-4" aria-hidden="true">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-orange text-white">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M4 10v4a1 1 0 0 0 1 1h2l5 4V5L7 9H5a1 1 0 0 0-1 1Zm12-1.5a4 4 0 0 1 0 7M18.5 6a7.5 7.5 0 0 1 0 12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
            <span class="min-w-0 text-ink">
                <strong class="block text-[15px] font-bold" data-preview-title-out>{{ $announcement->title ?: 'Mededeling' }}</strong>
                <span class="block whitespace-pre-line text-[13px] leading-snug" data-preview-message-out>{{ $announcement->message ?: 'Je bericht verschijnt hier.' }}</span>
            </span>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="admin-btn admin-btn-primary px-5 py-3">
                {{ $editing ? 'Wijzigingen opslaan' : 'Mededeling plaatsen' }}
            </button>
        </div>
    </form>
@endsection
