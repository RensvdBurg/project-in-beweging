<!doctype html>
{{--
    Layout van het admin-dashboard (los van de layout van de site).

    Secties per pagina:
      title      <title>
      heading    paginatitel
      subheading regel onder de titel (optioneel)
      back       URL van het terug-pijltje linksboven (optioneel; zonder = geen pijltje)
      actions    knoppen rechts naast de titel (optioneel)
      content    de pagina
--}}
@php
    $adminUser = auth()->user();
    $darkMode = $adminUser?->settings !== null && $adminUser->preferences()['darkMode'];

    // Iconen: paden voor een 24×24 SVG met stroke="currentColor".
    $adminNav = [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Dashboard',
            'icon' => 'M4 5a1 1 0 0 1 1-1h5v7H4V5Zm10-1h5a1 1 0 0 1 1 1v4h-6V4ZM4 15h6v5H5a1 1 0 0 1-1-1v-4Zm10-2h6v6a1 1 0 0 1-1 1h-5v-7Z'],
        ['route' => 'admin.users.index', 'active' => 'admin.users.*', 'label' => 'Gebruikers',
            'icon' => 'M16 20c-.4-2.6-2.6-4.5-6-4.5S4.4 17.4 4 20m6-7.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm6.5-6.8a3 3 0 0 1 0 5.6M20 19.5c-.2-1.7-1.1-3-2.6-3.8'],
        ['route' => 'admin.challenges.index', 'active' => 'admin.challenges.*', 'label' => 'Challenges',
            'icon' => 'M8 4h8v5a4 4 0 0 1-8 0V4ZM8 6H4v2a4 4 0 0 0 4 4m8-6h4v2a4 4 0 0 1-4 4m-4 1v4m-4 3h8m-6-3h4v3'],
        ['route' => 'admin.activities.index', 'active' => 'admin.activities.*', 'label' => 'Activiteiten',
            'icon' => 'M4 16l4.5-4.5a2 2 0 0 1 2.8 0L16 16m-2-2 1.5-1.5a2 2 0 0 1 2.8 0L20 14M6 20h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z'],
        ['route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'label' => 'Meldingen',
            'icon' => 'M5 3v18m0-16c3-2 5 2 8 0s5 2 8 0v11c-3 2-5-2-8 0s-5-2-8 0'],
        ['route' => 'admin.announcements.index', 'active' => 'admin.announcements.*', 'label' => 'Mededelingen',
            'icon' => 'M4 10v4a1 1 0 0 0 1 1h2l5 4V5L7 9H5a1 1 0 0 0-1 1Zm12-1.5a4 4 0 0 1 0 7M18.5 6a7.5 7.5 0 0 1 0 12'],
        ['route' => 'admin.friendships.index', 'active' => 'admin.friendships.*', 'label' => 'Vrienden',
            'icon' => 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z'],
        ['route' => 'admin.logs.index', 'active' => 'admin.logs.*', 'label' => 'Logs',
            'icon' => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01'],
    ];

    $homeIcon = 'M3 10.5 12 3l9 7.5V21a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1v-10.5z';
    $logoutIcon = 'M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H4';

    $adminStatus = (string) session('admin_status', '');
    $adminStatusType = session('admin_status_type', 'success');
@endphp
<html lang="nl" @class(['upmove-dark' => $darkMode])>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ $darkMode ? '#151920' : '#f7f8fa' }}">
    <title>@yield('title', 'Admin | UpMove')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-icon.svg') }}">

    @fonts
    @vite(['admin/resources/css/admin.css', 'admin/resources/js/admin.js'])
</head>
<body class="admin-body">
    {{-- ===== Zijbalk (vanaf laptopbreedte) ===== --}}
    <aside class="admin-sidebar fixed inset-y-0 left-0 z-30 hidden w-64 flex-col px-4 py-6 lg:flex">
        <a href="{{ route('admin.dashboard') }}" class="mb-8 flex items-center gap-2.5 px-2">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-orange text-[15px] font-extrabold text-white" aria-hidden="true">U</span>
            <span>
                <span class="block text-[16px] font-extrabold leading-tight tracking-tight">UpMove</span>
                <span class="admin-muted block text-[11px] font-bold">Admin dashboard</span>
            </span>
        </a>

        <nav aria-label="Admin-navigatie">
            <ul class="space-y-1">
                @foreach ($adminNav as $item)
                    <li>
                        <a href="{{ route($item['route']) }}" class="admin-nav-link" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="{{ $item['icon'] }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="mt-auto space-y-1">
            <div class="admin-divider mb-3 flex items-center gap-3 border-b px-2 pb-4">
                <span class="admin-avatar grid h-9 w-9 shrink-0 place-items-center rounded-full text-[12px] font-extrabold" aria-hidden="true">{{ $adminUser->initials() }}</span>
                <span class="min-w-0">
                    <span class="block truncate text-[13px] font-bold">{{ $adminUser->full_name }}</span>
                    <span class="admin-muted block truncate text-[11px] font-semibold">{{ $adminUser->username }}</span>
                </span>
            </div>

            <a href="{{ route('home') }}" class="admin-nav-link">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="{{ $homeIcon }}" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
                </svg>
                Naar de app
            </a>

            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="admin-nav-link w-full text-red-600 hover:bg-red-50 hover:text-red-600">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="{{ $logoutIcon }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    Uitloggen
                </button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- ===== Bovenbalk (telefoon en tablet) ===== --}}
        <header class="admin-topbar sticky top-0 z-20 px-4 pb-3 pt-[max(0.75rem,env(safe-area-inset-top))] sm:px-6 lg:hidden">
            <div class="mb-3 flex items-center gap-3">
                <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 flex-1 items-center gap-2.5">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-orange text-[15px] font-extrabold text-white" aria-hidden="true">U</span>
                    <span class="min-w-0">
                        <span class="block text-[15px] font-extrabold leading-tight tracking-tight">UpMove admin</span>
                        <span class="admin-muted block truncate text-[11px] font-bold">{{ $adminUser->username }}</span>
                    </span>
                </a>
                <a href="{{ route('home') }}" class="admin-icon-btn" aria-label="Naar de app" title="Naar de app">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="{{ $homeIcon }}" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
                    </svg>
                </a>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="admin-icon-btn text-red-600" aria-label="Uitloggen" title="Uitloggen">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="{{ $logoutIcon }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </form>
            </div>

            <nav class="-mx-4 overflow-x-auto px-4 sm:-mx-6 sm:px-6" aria-label="Admin-navigatie">
                <ul class="flex w-max gap-1.5">
                    @foreach ($adminNav as $item)
                        <li>
                            <a href="{{ route($item['route']) }}" class="admin-nav-link admin-card rounded-xl px-3.5 py-2 text-[12px]" @if (request()->routeIs($item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </header>

        {{-- ===== Pagina ===== --}}
        <main class="mx-auto w-full max-w-5xl px-4 pb-16 pt-4 sm:px-6 lg:px-10 lg:pt-10">
            <div class="mb-6 flex flex-wrap items-center gap-3">
                @hasSection('back')
                    <a href="@yield('back')" class="admin-icon-btn" aria-label="Terug" title="Terug">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>
                @endif
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-[22px] font-extrabold tracking-tight">@yield('heading')</h1>
                    @hasSection('subheading')
                        <p class="admin-muted mt-0.5 text-[12px] font-semibold">@yield('subheading')</p>
                    @endif
                </div>
                @hasSection('actions')
                    <div class="flex shrink-0 gap-2">@yield('actions')</div>
                @endif
            </div>

            @if ($adminStatus !== '')
                <p
                    class="mb-5 flex items-center gap-2 rounded-xl px-4 py-3 text-[12px] font-semibold {{ $adminStatusType === 'error' ? 'bg-red-50 text-red-600' : 'bg-teal-soft text-teal-text' }}"
                    role="{{ $adminStatusType === 'error' ? 'alert' : 'status' }}"
                    aria-live="polite">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        @if ($adminStatusType === 'error')
                            <path d="M12 8v5m0 3h.01M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        @else
                            <path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        @endif
                    </svg>
                    {{ $adminStatus }}
                </p>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- Gedeelde bevestiging voor verwijderknoppen (formulieren met data-confirm, zie admin/resources/js/admin.js). --}}
    <dialog id="admin-confirm-dialog" class="admin-dialog m-auto w-[calc(100%-2rem)] max-w-sm rounded-[20px] bg-white p-0 text-ink shadow-2xl">
        <div class="p-6">
            <span class="mb-4 grid h-11 w-11 place-items-center rounded-full bg-red-50 text-red-600" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                    <path d="M4 7h16M10 11v6m4-6v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4h6v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <h2 class="text-[16px] font-extrabold">Weet je het zeker?</h2>
            <p id="admin-confirm-message" class="admin-muted mt-2 text-[12px] leading-relaxed"></p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" id="admin-confirm-cancel" class="admin-btn admin-btn-secondary">Annuleren</button>
                <button type="button" id="admin-confirm-ok" class="admin-btn bg-red-600 text-white hover:bg-red-700">Verwijderen</button>
            </div>
        </div>
    </dialog>
</body>
</html>
