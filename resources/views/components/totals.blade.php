@props(['totals','figures','year'])
@php
$detail = array_filter([
    $totals['overdue'] ? hub_money($totals['overdue']).' scaduti' : null,
    $totals['later'] && ($year === null || $year === $figures->today->year) ? hub_money($totals['later']).' dopo il '.$figures->today->year : null,
]);
@endphp
<div class="stat-grid">
<x-stat :label="'Incassato'.($year ? ' '.$year : '')" :value="hub_money($totals['collected'])" detail="Soldi arrivati sul conto"/>
<x-stat :label="'Da parte per le tasse · '.($figures->basisPoints/100).'%'" :value="hub_money($totals['reserve'])" detail="Da non toccare" tone="tax"/>
<x-stat label="Ti resta" :value="hub_money($totals['net'])" detail="Incassato meno tasse" tone="accent"/>
<x-stat label="Da incassare" :value="hub_money($totals['open'])" :detail="$detail ? implode(' · ', $detail) : 'Niente di scaduto'" :tone="$totals['overdue'] ? 'alert' : ''"/>
</div>
