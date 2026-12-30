@props(['invoice','showClient'=>false])
@php($status = $invoice->status())
<div class="row">
<div class="row-main"><a href="/fatture/{{ $invoice->id }}"><strong>{{ $showClient ? $invoice->client->name : ($invoice->description ?: $invoice->kindLabel()) }}</strong></a>
<small>{{ implode(' · ', array_filter([$showClient ? ($invoice->description ?: $invoice->kindLabel()) : null, $invoice->number ? 'n. '.$invoice->number : null, 'fattura '.$invoice->issued_on->format('d/m/Y'), $status === 'paid' ? 'incassata '.$invoice->payments->last()->paid_on->format('d/m/Y') : ($invoice->due_on ? 'scadenza '.$invoice->due_on->format('d/m/Y') : null)])) }}</small></div>
<div class="row-amount"><strong>{{ hub_money($invoice->total_cents) }}</strong>@if($status !== 'paid' && $invoice->collectedCents())<small>restano {{ hub_money($invoice->remainingCents()) }}</small>@endif</div>
<span class="badge {{ $status }}">{{ $invoice->statusLabel() }}</span>
<div class="row-action">
@if($status !== 'paid')
<details class="pop"><summary class="button secondary">Incassa</summary><form method="post" action="/fatture/{{ $invoice->id }}/incasso" class="pop-body stack">@csrf
<label>Data incasso<input type="date" name="paid_on" value="{{ hub_today()->toDateString() }}" max="{{ hub_today()->toDateString() }}" required></label>
<label>Importo (€)<input name="amount" inputmode="decimal" value="{{ hub_amount($invoice->remainingCents()) }}" required><small class="muted">Riducilo se è un acconto.</small></label>
<button class="button primary wide">Segna incassata</button></form></details>
@else
<a class="text-link" href="/fatture/{{ $invoice->id }}" aria-label="Apri fattura {{ $invoice->number }}">Apri</a>
@endif
</div></div>
