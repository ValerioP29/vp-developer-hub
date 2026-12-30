<x-layout :title="$client->name">
@php($query = '?anno='.($year ?? 'tutti'))
<div class="page-heading"><div><h1>{{ $client->name }}</h1><p class="muted">{{ implode(' · ', array_filter([$client->isActive() ? null : 'Archiviato', $client->contact_name, $client->email, $client->phone])) }}</p></div>
<div class="heading-actions"><x-years :years="$figures->years()" :year="$year" all/><details class="pop"><summary class="button secondary"><x-icon name="download"/>Riepilogo</summary><div class="pop-body menu"><a href="/clienti/{{ $client->id }}/riepilogo/pdf{{ $query }}"><strong>PDF</strong><small>Fatture e lavori, senza tasse: puoi girarlo al cliente</small></a><a href="/clienti/{{ $client->id }}/riepilogo/csv{{ $query }}"><strong>Excel (CSV)</strong><small>Completo, con tasse e note: solo per te</small></a></div></details><a class="button secondary" href="/clienti/{{ $client->id }}/modifica">Modifica</a></div></div>
<x-totals :totals="$totals" :figures="$figures" :year="$year"/>
@foreach([['Continuative','Fatture che tornano: agenzie web ogni mese e accordi di manutenzione',['agency','maintenance']],['Una tantum','Sviluppo e implementazioni',['development']]] as [$heading,$hint,$kinds])
<section class="card"><div class="card-heading"><div><h2>{{ $heading }}</h2><small class="muted">{{ $hint }}</small></div></div>
@if(collect($kinds)->every(fn($k)=>empty($invoices[$k])))<x-empty :text="'Nessuna fattura'.($year ? ' nel '.$year : '').'.'"/>@endif
@foreach($kinds as $kind)@if(!empty($invoices[$kind]))
@if(count($kinds) > 1)<h3 class="group-title"><i class="dot {{ $kind }}"></i>{{ \App\Models\Invoice::KINDS[$kind] }}</h3>@endif
@php([$waiting, $paid] = $invoices[$kind]->partition(fn($i)=>$i->remainingCents() > 0))
@foreach($waiting->reverse() as $invoice)<x-invoice-row :invoice="$invoice"/>@endforeach
@foreach($paid as $invoice)<x-invoice-row :invoice="$invoice"/>@endforeach
@endif @endforeach
</section>
@endforeach
<section class="card" id="lavori"><div class="card-heading"><h2>Cosa ho fatto</h2><span class="muted">{{ $logs->count() }} {{ $logs->count() === 1 ? 'lavoro' : 'lavori' }}@if($logs->sum('minutes')) · {{ hub_hours($logs->sum('minutes')) }}@endif</span></div>
<form method="post" action="/clienti/{{ $client->id }}/lavori" class="log-form">@csrf
<label>Data<input type="date" name="done_on" value="{{ old('done_on',hub_today()->toDateString()) }}" required></label>
<label class="grow">Lavoro svolto<textarea name="description" rows="1" required maxlength="5000" placeholder="Es. nuova pagina contatti, fix login">{{ old('description') }}</textarea></label>
<label class="short">Ore (se vuoi)<input name="hours" inputmode="decimal" value="{{ old('hours') }}" placeholder="1,5"></label>
<button class="button primary">Aggiungi</button></form>
@forelse($logs as $log)<div class="row log-row"><time datetime="{{ $log->done_on->toDateString() }}">{{ $log->done_on->format('d/m/Y') }}</time><div class="row-main log-text">{{ $log->description }}</div><span class="muted">{{ hub_hours($log->minutes) }}</span><a class="text-link" href="/lavori/{{ $log->id }}">Modifica</a></div>@empty<x-empty text="Segna qui i lavori svolti: finiscono anche nel riepilogo."/>@endforelse
</section>
</x-layout>
