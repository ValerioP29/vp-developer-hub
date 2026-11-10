<x-layout title="Entrate e accantonamenti">
<div class="page-heading"><div><div class="eyebrow">INCASSI EFFETTIVI · SOLO SUPER ADMIN</div><h1>Entrate e accantonamenti</h1><p>Dal {{ $report['from'] }} al {{ $report['to'] }}, estremi inclusi. {{ $report['tenant_id'] ? $tenants->find($report['tenant_id'])->name : 'Tutti i clienti' }}.</p></div><div class="heading-actions income-actions"><a class="button" href="{{ '/income/csv?'.http_build_query(request()->only(['period','month','year','from','to','tenant_id'])) }}">Esporta CSV</a><a class="text-link" href="/admin/settings">Impostazioni amministrative</a></div></div>
<form method="get" action="/income" class="card padded form-grid">
<label>Periodo<select name="period">@foreach(['month'=>'Mese','year'=>'Anno','custom'=>'Personalizzato','all'=>'Tutto lo storico'] as $key=>$label)<option value="{{ $key }}" @selected(request('period','month')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Mese<input type="month" name="month" value="{{ request('month', now(config('hub.timezone'))->format('Y-m')) }}"></label>
<label>Anno<input type="number" name="year" min="1900" max="2100" value="{{ request('year', now(config('hub.timezone'))->year) }}"></label>
<label>Dal<input type="date" name="from" value="{{ request('from') }}"></label>
<label>Al<input type="date" name="to" value="{{ request('to') }}"></label>
<label>Cliente<select name="tenant_id"><option value="">Tutti i clienti</option>@foreach($tenants as $tenant)<option value="{{ $tenant->id }}" @selected($report['tenant_id']===$tenant->id)>{{ $tenant->name }}</option>@endforeach</select></label>
<div><button class="button primary">Filtra</button> <a class="text-link" href="/income">Azzera</a></div>
<p class="footnote full-width">Scegli il tipo di periodo: Mese usa il mese, Anno usa l’anno, Personalizzato usa Dal/Al; Tutto lo storico include tutte le date registrate.</p>
</form>
@include('hub.income-summary', ['income' => $report])
<section class="card padded mt-6"><h2>Ripartizione per cliente</h2><div class="table-scroll"><table><thead><tr><th>Cliente</th><th>Incassi lordi</th><th>Accantonamento stimato</th><th>Disponibile stimato</th><th>Fatturato</th><th>Crediti da incassare</th><th>Non riconciliati</th></tr></thead><tbody>
@forelse($report['clients'] as $client)<tr><td><a class="text-link" href="{{ '/income?'.http_build_query(array_merge(request()->only(['period','month','year','from','to']), ['tenant_id'=>$client['tenant_id']])) }}">{{ $client['name'] }}</a></td>@foreach(['collected_cents','reserve_cents','available_cents','billed_cents','outstanding_cents'] as $key)<td>{{ hub_money($client[$key]) }}</td>@endforeach<td>{{ $client['unreconciled'] }}</td></tr>@empty<tr><td colspan="7">Nessun cliente presente.</td></tr>@endforelse
</tbody></table></div></section>
@foreach(['monthly'=>'Andamento mensile','annual'=>'Andamento annuale'] as $key=>$title)
<section class="card padded mt-6"><h2>{{ $title }}</h2><p class="footnote">Incassi per data effettiva nel periodo filtrato. Anni e mesi ai margini possono essere parziali.</p><div class="table-scroll"><table><thead><tr><th>Periodo</th><th>Incassi lordi</th><th>Andamento incassi</th><th>Accantonamento stimato</th><th>Disponibile stimato</th></tr></thead><tbody>
@php($maximum = max(1, ...array_column($report[$key], 'collected_cents')))
@foreach($report[$key] as $point)<tr><td>{{ $point['period'] }}</td><td>{{ hub_money($point['collected_cents']) }}</td><td><meter min="0" max="{{ $maximum }}" value="{{ $point['collected_cents'] }}" aria-label="Incassi {{ $point['period'] }}: {{ hub_money($point['collected_cents']) }}">{{ hub_money($point['collected_cents']) }}</meter></td><td>{{ hub_money($point['reserve_cents']) }}</td><td>{{ hub_money($point['available_cents']) }}</td></tr>@endforeach
</tbody></table></div></section>
@endforeach
<p class="footnote">La stima è arrotondata al centesimo su ciascun totale visualizzato: la somma degli accantonamenti per cliente o mese può differire di qualche centesimo dalla stima sul totale. Nessun movimento di accantonamento o prelievo viene creato.</p>
</x-layout>
