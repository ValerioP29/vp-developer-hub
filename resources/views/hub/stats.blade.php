<x-layout title="Statistiche">
@php
$k = \App\Models\Invoice::KINDS;
$total = max(1, $totals['collected']);
$recurring = $kinds['agency'] + $kinds['maintenance'];
$elapsed = $year === $current ? $figures->today->month : 12;
$delta = $previous['collected'] ? ($totals['collected'] - $previous['collected']) / $previous['collected'] : null;
$max = max(1, ...array_map(fn($m) => $m['collected'] + $m['open'], $months));
@endphp
<div class="page-heading"><h1>Statistiche {{ $year }}</h1><x-years :years="$figures->years()" :year="$year"/></div>
<div class="stat-grid">
<x-stat label="Incassato" :value="hub_money($totals['collected'])" :detail="$delta === null ? 'Nessun incasso nel '.($year-1).' da confrontare' : ($delta >= 0 ? '+' : '−').hub_percent(abs($delta)).' sul '.($year-1)"/>
<x-stat label="Media al mese" :value="hub_money(intdiv($totals['collected'], $elapsed))" :detail="'Su '.$elapsed.($elapsed === 1 ? ' mese' : ' mesi')"/>
@if($year === $current)<x-stat label="Previsione fine anno" :value="hub_money($yearForecast['total'])" detail="Se incassi tutto il previsto entro dicembre" tone="accent"/>@else<x-stat label="Rimasto da incassare" :value="hub_money($yearForecast['open'])" :detail="'Atteso entro il '.$year"/>@endif
<x-stat label="Parte continuativa" :value="hub_percent($recurring / $total)" :detail="hub_money($recurring).' da agenzie e manutenzione'"/>
</div>
<section class="card"><div class="card-heading"><h2>Mese per mese</h2><div class="legend">@foreach($k as $kind=>$label)<span><i class="dot {{ $kind }}"></i>{{ $label }}</span>@endforeach<span><i class="dot open"></i>Da incassare</span></div></div>
<div class="chart" role="img" aria-label="Incassi mensili {{ $year }}, dettaglio nella tabella sotto">
@foreach($months as $m)<div class="bar" tabindex="0"><div class="tip"><strong>{{ ucfirst($m['label']) }} · {{ hub_money($m['collected']) }}</strong>@foreach($k as $kind=>$label)@if($m[$kind])<span>{{ $label }}: {{ hub_money($m[$kind]) }}</span>@endif @endforeach @if($m['open'])<span>Da incassare: {{ hub_money($m['open']) }}</span>@endif</div>
<div class="track">@if($m['open'])<i class="open" style="height:{{ round(100*$m['open']/$max,2) }}%"></i>@endif @foreach(array_reverse(array_keys($k)) as $kind)@if($m[$kind])<i class="{{ $kind }}" style="height:{{ round(100*$m[$kind]/$max,2) }}%"></i>@endif @endforeach</div><small>{{ $m['label'] }}</small></div>@endforeach</div>
<details class="more"><summary>Vedi i numeri</summary><div class="table-scroll" tabindex="0"><table><thead><tr><th>Mese</th>@foreach($k as $label)<th class="num">{{ $label }}</th>@endforeach<th class="num">Incassato</th><th class="num">Tasse</th><th class="num">Da incassare</th></tr></thead><tbody>@foreach($months as $m)<tr><td>{{ ucfirst($m['label']) }}</td>@foreach(array_keys($k) as $kind)<td class="num">{{ hub_money($m[$kind]) }}</td>@endforeach<td class="num"><strong>{{ hub_money($m['collected']) }}</strong></td><td class="num">{{ hub_money($figures->reserve($m['collected'])) }}</td><td class="num">{{ hub_money($m['open']) }}</td></tr>@endforeach</tbody></table></div></details></section>
<div class="two">
<section class="card"><div class="card-heading"><h2>Per tipo</h2></div>@foreach($k as $kind=>$label)<div class="share"><div><span><i class="dot {{ $kind }}"></i>{{ $label }}</span><strong>{{ hub_money($kinds[$kind]) }} · {{ hub_percent($kinds[$kind]/$total) }}</strong></div><div class="meter"><i class="{{ $kind }}" style="width:{{ round(100*$kinds[$kind]/$total,2) }}%"></i></div></div>@endforeach</section>
<section class="card"><div class="card-heading"><h2>Per cliente</h2></div>@forelse($byClient as $id=>$cents)<div class="share"><div><a class="table-link" href="/clienti/{{ $id }}?anno={{ $year }}">{{ $clients[$id] }}</a><strong>{{ hub_money($cents) }} · {{ hub_percent($cents/$total) }}</strong></div><div class="meter"><i style="width:{{ round(100*$cents/$total,2) }}%"></i></div></div>@empty<x-empty text="Nessun incasso in questo anno."/>@endforelse</section>
</div>

<div class="page-heading second" id="obiettivo"><h2>Obiettivo {{ $goalYear }}</h2><div class="tabs">@foreach([$current,$current+1] as $y)<a href="/statistiche?anno={{ $year }}&obiettivo={{ $y }}#obiettivo" @class(['active'=>$goalYear===$y]) @if($goalYear===$y) aria-current="true" @endif>{{ $y }}</a>@endforeach</div></div>
<section class="card padded">
<form method="post" action="/obiettivo" class="inline-form">@csrf @method('PUT')<input type="hidden" name="year" value="{{ $goalYear }}"><label>Quanto vuoi incassare nel {{ $goalYear }} (€)<input name="target" inputmode="decimal" value="{{ old('target',$target ? hub_amount($target) : '') }}" placeholder="40.000" required></label><button class="button primary">Salva obiettivo</button></form>
@if($target)
@php($sure = $goalYear === $current ? $forecast['collected'] : 0)
<div class="goal"><div class="goal-head"><span>@if($sure)Incassati {{ hub_money($sure) }} · @endif previsti {{ hub_money($forecast['total']) }}</span><strong>{{ hub_percent($forecast['total']/$target) }} di {{ hub_money($target) }}</strong></div><div class="meter big"><i class="agency" style="width:{{ min(100,round(100*$sure/$target,2)) }}%"></i><i class="soft" style="width:{{ max(0,min(100-100*$sure/$target,round(100*($forecast['total']-$sure)/$target,2))) }}%"></i></div></div>
<div class="facts">
<div><small>Obiettivo al mese</small><strong>{{ hub_money($plan['target_monthly']) }}</strong></div>
<div><small>Netto dopo le tasse</small><strong>{{ hub_money($target - $figures->reserve($target)) }}</strong></div>
<div><small>Ancora da trovare</small><strong>{{ hub_money($plan['gap']) }}</strong></div>
</div>
@if($plan['gap'])<h3>Per arrivarci ti serve una di queste</h3><ul class="ways">
<li><strong>{{ hub_money($plan['gap_monthly']) }} in più al mese</strong> per {{ $plan['months'] }} {{ $plan['months'] === 1 ? 'mese' : 'mesi' }}</li>
@if($plan['recurring_needed'])<li><strong>{{ $plan['recurring_needed'] }} {{ $plan['recurring_needed'] === 1 ? 'nuovo accordo continuativo' : 'nuovi accordi continuativi' }}</strong> da {{ hub_money($plan['rate']) }} al mese, la tua media di oggi</li>@endif
@if($plan['projects_needed'])<li><strong>{{ $plan['projects_needed'] }} {{ $plan['projects_needed'] === 1 ? 'progetto una tantum' : 'progetti una tantum' }}</strong> da {{ hub_money($plan['project']) }}, la tua media dell’ultimo anno</li>@endif
</ul>@else<p class="reached"><x-icon name="check"/>Con quello che è previsto ci arrivi già: puoi alzarlo.</p>@endif
@endif
</section>
<div class="two">
<section class="card"><div class="card-heading"><div><h2>Proiezione {{ $goalYear }}</h2><small class="muted">@if($goalYear === $current) Quello che c’è già più il continuativo che manca @else Se non cambia niente rispetto a oggi @endif</small></div><strong class="big-number">{{ hub_money($forecast['total']) }}</strong></div>
@if($goalYear === $current)
<div class="line"><span>Già incassato</span><strong>{{ hub_money($forecast['collected']) }}</strong></div><div class="line"><span>Fatture da incassare entro dicembre</span><strong>{{ hub_money($forecast['open']) }}</strong></div><div class="line"><span>Continuativo non ancora inserito</span><strong>{{ hub_money($forecast['recurring']) }}</strong></div>
@else
@foreach($forecast['lines'] as $line)<div class="line"><span><i class="dot {{ $line['kind'] }}"></i>{{ $line['client']->name }}@if($line['rate'])<small class="muted">{{ hub_money($line['rate']) }} al mese</small>@endif</span><strong>{{ hub_money($line['amount']) }}</strong></div>@endforeach
<div class="line"><span><i class="dot development"></i>Una tantum<small class="muted">come negli ultimi 12 mesi</small></span><strong>{{ hub_money($forecast['one_off']) }}</strong></div>
@endif
<div class="line total"><span>Dopo le tasse ({{ $figures->basisPoints/100 }}%)</span><strong>{{ hub_money($forecast['total'] - $figures->reserve($forecast['total'])) }}</strong></div></section>
<section class="card"><div class="card-heading"><div><h2>Quanto alzare l’asticella</h2><small class="muted">Partendo dai {{ hub_money($base) }} del {{ $goalYear-1 }}</small></div></div>
@if($base)<div class="table-scroll" tabindex="0"><table><thead><tr><th>Crescita</th><th class="num">Anno</th><th class="num">Al mese</th><th></th></tr></thead><tbody>@foreach([10,20,30,50] as $p)@php($t = intdiv($base*(100+$p),100))<tr><td><strong>+{{ $p }}%</strong></td><td class="num">{{ hub_money($t) }}</td><td class="num">{{ hub_money(intdiv($t,12)) }}</td><td class="num"><form method="post" action="/obiettivo">@csrf @method('PUT')<input type="hidden" name="year" value="{{ $goalYear }}"><input type="hidden" name="target" value="{{ hub_amount($t) }}"><button class="link-button">Usa</button></form></td></tr>@endforeach</tbody></table></div>@else<x-empty :text="'Servono incassi nel '.($goalYear-1).' per calcolare la crescita.'"/>@endif</section>
</div>
</x-layout>
