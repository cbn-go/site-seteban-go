@php
    $investmentCourse = $investmentCourse ?? ($course ?? ($featuredCourse ?? (($courses[0] ?? null))));
    $investment = is_array($investmentCourse['investimento'] ?? null) ? $investmentCourse['investimento'] : null;
    $generalPrices = is_array($investment['geral'] ?? null) ? $investment['geral'] : [];
    $unitPrices = is_array($investment['por_unidade'] ?? null) ? $investment['por_unidade'] : [];
    $investmentUnits = $investmentUnits ?? ($courseUnits ?? ($units ?? []));
    $unitNames = [];
    foreach ($investmentUnits as $investmentUnit) {
        if (is_array($investmentUnit) && isset($investmentUnit['slug'])) {
            $unitNames[(string) $investmentUnit['slug']] = (string) ($investmentUnit['nome'] ?? $investmentUnit['slug']);
        }
    }
    $sedeOnlyPrices = $generalPrices === [] && $unitPrices !== [];
@endphp
@if($investment !== null && ($generalPrices !== [] || $unitPrices !== []))
    @if($generalPrices !== [])
    <ul class="space-y-1">
        @foreach($generalPrices as $price)
        <li>
            <span class="font-semibold">{{ $price['descricao'] }}:</span> {{ $price['valor'] }}@if(!empty($price['parcelas'])) em {{ $price['parcelas'] }}x @endif
            @if(!empty($price['observacao']))<span class="block text-small text-neutral-600">{{ $price['observacao'] }}</span>@endif
        </li>
        @endforeach
    </ul>
    @endif
    @if($sedeOnlyPrices)
        @foreach($investmentUnits as $investmentUnit)
            @php $unitSlug = (string) ($investmentUnit['slug'] ?? ''); @endphp
            @if($unitSlug !== '')
            <p class="mt-2 font-semibold">{{ $unitNames[$unitSlug] ?? $unitSlug }}</p>
            @if(!empty($unitPrices[$unitSlug]))
            <ul class="space-y-1">
                @foreach($unitPrices[$unitSlug] as $price)
                <li>
                    <span class="font-semibold">{{ $price['descricao'] }}:</span> {{ $price['valor'] }}@if(!empty($price['parcelas'])) em {{ $price['parcelas'] }}x @endif
                    @if(!empty($price['observacao']))<span class="block text-small text-neutral-600">{{ $price['observacao'] }}</span>@endif
                </li>
                @endforeach
            </ul>
            @else
            <p><span class="tag-confirmar">Consulte a secretaria</span></p>
            @endif
            @endif
        @endforeach
    @elseif($unitPrices !== [])
    <details class="mt-2 text-small">
        <summary class="cursor-pointer font-semibold text-primary-800">Valores diferentes por unidade</summary>
        @foreach($unitPrices as $unitSlug => $prices)
        <p class="mt-2 font-semibold">{{ $unitNames[$unitSlug] ?? $unitSlug }}</p>
        <ul class="space-y-1">
            @foreach($prices as $price)
            <li>{{ $price['descricao'] }}: {{ $price['valor'] }}@if(!empty($price['parcelas'])) em {{ $price['parcelas'] }}x @endif @if(!empty($price['observacao']))<span class="text-neutral-600">({{ $price['observacao'] }})</span>@endif</li>
            @endforeach
        </ul>
        @endforeach
    </details>
    @endif
@else
    <span class="tag-confirmar">Consulte a secretaria</span>
@endif
