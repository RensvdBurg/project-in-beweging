{{--
    Staafdiagram met één reeks (geen legenda nodig: de titel zegt wat er staat).
    Verwacht:
      $id       unieke id (voor aria en de tabel)
      $title    titel, $subtitle uitleg eronder
      $points   lijst van ['label' => volledige naam, 'short' => as-label, 'value' => int]
      $unit     eenheid in enkelvoud/meervoud: ['actieve gebruiker', 'actieve gebruikers']
      $every    toon elk n-de label op de x-as (de laatste altijd)
    Hover/focus-tooltip: admin/resources/js/admin.js (data-bar-chart).
--}}
@php
    $values = array_column($points, 'value');
    $max = max($values ?: [0]);

    // Schone, even bovengrens voor de y-as (4, 10, 20, 40, 100, 200, …), zodat de middelste lijn
    // altijd een heel getal is.
    $niceMax = 4;
    if ($max > 4) {
        $magnitude = 10 ** (int) floor(log10($max));
        foreach ([1, 2, 4, 10] as $multiplier) {
            $candidate = $multiplier * $magnitude;
            if ($candidate >= $max && $candidate % 2 === 0) {
                $niceMax = $candidate;
                break;
            }
        }
    }
    $ticks = [$niceMax, intdiv($niceMax, 2), 0];
    $peakIndex = $max > 0 ? array_search($max, $values, true) : null;
    $unitFor = fn (int $value): string => $value === 1 ? $unit[0] : $unit[1];
    $total = array_sum($values);
@endphp

<section class="admin-card p-5" aria-labelledby="{{ $id }}-title" data-bar-chart>
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <div>
            <h2 id="{{ $id }}-title" class="text-[15px] font-extrabold tracking-tight">{{ $title }}</h2>
            <p class="admin-muted mt-0.5 text-[12px] font-semibold">{{ $subtitle }}</p>
        </div>
        <p class="admin-muted text-[12px] font-semibold">Totaal: <span class="font-extrabold text-ink admin-chart-strong">{{ number_format($total, 0, ',', '.') }}</span></p>
    </div>

    {{-- Grafiek: y-as links, staven met een raster van drie lijnen erachter. --}}
    <div class="flex gap-2" aria-hidden="true">
        <div class="admin-muted flex h-40 w-7 shrink-0 flex-col justify-between text-right text-[10px] font-semibold leading-none">
            @foreach ($ticks as $tick)
                <span class="-translate-y-1/2 first:translate-y-0 last:translate-y-0">{{ number_format($tick, 0, ',', '.') }}</span>
            @endforeach
        </div>

        <div class="relative min-w-0 flex-1">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-40">
                @foreach ($ticks as $i => $tick)
                    <span class="admin-chart-grid absolute inset-x-0 h-px" style="top: {{ $i * 50 }}%"></span>
                @endforeach
            </div>

            <div class="relative flex h-40 items-end">
                @foreach ($points as $index => $point)
                    @php $height = $niceMax > 0 ? round($point['value'] / $niceMax * 100, 2) : 0; @endphp
                    <button
                        type="button"
                        class="admin-chart-slot group relative flex h-full min-w-0 flex-1 items-end justify-center px-px focus-visible:outline-none"
                        data-label="{{ $point['label'] }}"
                        data-value="{{ number_format($point['value'], 0, ',', '.') }} {{ $unitFor($point['value']) }}"
                        aria-label="{{ $point['label'] }}: {{ $point['value'] }} {{ $unitFor($point['value']) }}"
                        tabindex="0">
                        @if ($point['value'] > 0)
                            <span class="admin-chart-bar block w-full max-w-6 rounded-t-[4px]" style="height: {{ $height }}%"></span>
                        @endif
                        @if ($index === $peakIndex)
                            <span class="admin-chart-peak pointer-events-none absolute left-1/2 -translate-x-1/2 text-[10px] font-extrabold"
                                style="bottom: calc({{ $height }}% + 3px)">{{ $point['value'] }}</span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- X-as: elk n-de label en altijd de laatste; een label vlak voor de laatste valt weg (geen overlap). --}}
            @php $lastIndex = count($points) - 1; @endphp
            <div class="admin-muted mt-2 flex text-[10px] font-semibold">
                @foreach ($points as $index => $point)
                    @php $showLabel = $loop->last || ($index % $every === 0 && $lastIndex - $index >= (int) ceil($every / 2)); @endphp
                    <span @class(['relative min-w-0 flex-1 whitespace-nowrap', 'text-center' => ! $loop->last])>
                        @if ($showLabel)
                            <span @class(['absolute right-0' => $loop->last])>{{ $point['short'] }}</span>
                        @endif
                    </span>
                @endforeach
            </div>

            <div class="admin-chart-tooltip pointer-events-none absolute z-10 hidden -translate-x-1/2 rounded-xl px-3 py-2 text-[12px] shadow-lg" role="presentation">
                <strong class="block text-[14px] font-extrabold" data-tooltip-value></strong>
                <span class="admin-muted block font-semibold" data-tooltip-label></span>
            </div>
        </div>
    </div>

    {{-- Tabelweergave: alle waarden zonder te hoeven hoveren (ook voor schermlezers). --}}
    <details class="mt-4">
        <summary class="admin-muted cursor-pointer text-[12px] font-bold hover:text-orange">Bekijk als tabel</summary>
        <table class="mt-2 w-full text-left text-[12px]">
            <caption class="sr-only">{{ $title }}</caption>
            <thead>
                <tr class="admin-muted">
                    <th scope="col" class="py-1 font-bold">Periode</th>
                    <th scope="col" class="py-1 text-right font-bold">Aantal</th>
                </tr>
            </thead>
            <tbody>
                @foreach (array_reverse($points) as $point)
                    <tr class="admin-row">
                        <td class="py-1.5 font-semibold">{{ $point['label'] }}</td>
                        <td class="py-1.5 text-right font-extrabold tabular-nums">{{ number_format($point['value'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
</section>
