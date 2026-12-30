<x-layout title="Panoramica">
<div class="page-heading"><h1>Panoramica</h1><x-years :years="$figures->years()" :year="$year"/></div>
<x-totals :totals="$totals" :figures="$figures" :year="$year"/>
@php($open = $figures->open($year))
<section class="card"><div class="card-heading"><h2>Prossime da incassare</h2><span class="muted">{{ $open->count() }} in tutto</span></div>
@forelse($open->take(8) as $invoice)<x-invoice-row :invoice="$invoice" show-client/>@empty<x-empty text="Nessuna fattura da incassare."/>@endforelse
@if($open->count() > 8)<details class="more"><summary>Mostra le altre {{ $open->count() - 8 }}</summary>@foreach($open->slice(8) as $invoice)<x-invoice-row :invoice="$invoice" show-client/>@endforeach</details>@endif
</section>
<section class="card"><div class="card-heading"><h2>Per cliente · {{ $year }}</h2><a class="text-link" href="/clienti/nuovo">+ Nuovo cliente</a></div>
@if($clients->isEmpty())<x-empty text="Inserisci il primo cliente per iniziare."/>@else
<div class="table-scroll" tabindex="0"><table><thead><tr><th>Cliente</th><th class="num">Incassato</th><th class="num">Tasse {{ $figures->basisPoints/100 }}%</th><th class="num">Ti resta</th><th class="num">Da incassare</th></tr></thead><tbody>
@foreach($clients as $row)<tr><td><a class="table-link" href="/clienti/{{ $row['client']->id }}?anno={{ $year }}">{{ $row['client']->name }}</a></td><td class="num">{{ hub_money($row['totals']['collected']) }}</td><td class="num">{{ hub_money($row['totals']['reserve']) }}</td><td class="num"><strong>{{ hub_money($row['totals']['net']) }}</strong></td><td class="num">{{ hub_money($row['totals']['open']) }}@if($row['totals']['overdue'])<br><small class="late">{{ hub_money($row['totals']['overdue']) }} scaduti</small>@endif</td></tr>@endforeach
</tbody><tfoot><tr><td>Totale</td><td class="num">{{ hub_money($totals['collected']) }}</td><td class="num">{{ hub_money($totals['reserve']) }}</td><td class="num">{{ hub_money($totals['net']) }}</td><td class="num">{{ hub_money($totals['open']) }}</td></tr></tfoot></table></div>@endif
</section>
<details class="settings"><summary>Percentuale tasse: {{ $figures->basisPoints/100 }}%</summary><form method="post" action="/tasse" class="inline-form">@csrf @method('PUT')<label>Percentuale da mettere da parte<input type="number" name="percent" min="0" max="100" step="1" value="{{ intdiv($figures->basisPoints,100) }}" required></label><button class="button secondary">Salva</button></form><p class="muted">È una stima per non farsi trovare scoperti: l’importo vero te lo dà il commercialista.</p></details>
</x-layout>
