<x-layout :title="$invoice->exists ? 'Fattura' : 'Nuova fattura'">
<div class="page-heading"><div><h1>{{ $invoice->exists ? 'Fattura'.($invoice->number ? ' n. '.$invoice->number : '') : 'Nuova fattura' }}</h1>@if($invoice->exists)<p class="muted">{{ $invoice->client->name }}</p>@endif</div>@if($invoice->exists)<span class="badge {{ $invoice->status() }}">{{ $invoice->statusLabel() }}</span>@endif</div>
@if($clients->isEmpty())<section class="card"><x-empty text="Prima serve un cliente. "><a class="text-link" href="/clienti/nuovo">Crea cliente</a></x-empty></section>@else
<form method="post" action="{{ $invoice->exists ? '/fatture/'.$invoice->id : '/fatture' }}" class="card form-card">@csrf @if($invoice->exists) @method('PUT') @endif
<div class="form-grid">
@if(!$invoice->exists)<label class="full">Cliente<select name="tenant_id" required><option value="">Scegli…</option>@foreach($clients as $c)<option value="{{ $c->id }}" @selected((int)old('tenant_id',$invoice->tenant_id)===$c->id)>{{ $c->name }}</option>@endforeach</select></label>@endif
<fieldset class="full kinds"><legend>Tipo</legend>@foreach(\App\Models\Invoice::KINDS as $kind=>$label)<label><input type="radio" name="kind" value="{{ $kind }}" @checked(old('kind',$invoice->kind)===$kind) required><span><strong>{{ $label }}</strong><small>{{ ['agency'=>'Continuativa, tutti i mesi','maintenance'=>'Continuativa, accordo','development'=>'Progetto o implementazione'][$kind] }}</small></span></label>@endforeach</fieldset>
<label class="full">Descrizione<input name="description" value="{{ old('description',$invoice->description) }}" maxlength="2000" placeholder="Es. Collaborazione, sito nuovo, canone manutenzione"></label>
<label>Importo (€)<input name="total" inputmode="decimal" value="{{ old('total',$invoice->exists ? hub_amount($invoice->total_cents) : '') }}" required placeholder="1.500,00"></label>
<label>Numero fattura (anche dopo)<input name="number" value="{{ old('number',$invoice->number) }}" maxlength="100"></label>
<label>Data fattura<input type="date" name="issued_on" value="{{ old('issued_on',$invoice->issued_on?->toDateString()) }}" required></label>
<label>Scadenza pagamento<input type="date" name="due_on" value="{{ old('due_on',$invoice->due_on?->toDateString()) }}"></label>
@if(!$invoice->exists)
<label>Ripeti ogni mese<select name="repeat">@foreach([1=>'No, solo questa',2=>'2 mesi',3=>'3 mesi',4=>'4 mesi',5=>'5 mesi',6=>'6 mesi',7=>'7 mesi',8=>'8 mesi',9=>'9 mesi',10=>'10 mesi',11=>'11 mesi',12=>'12 mesi',24=>'24 mesi'] as $n=>$text)<option value="{{ $n }}" @selected((int)old('repeat',1)===$n)>{{ $text }}</option>@endforeach</select><small class="muted">Crea già tutte le prossime da incassare.</small></label>
<div class="paid-now"><label class="check"><input type="checkbox" name="paid" value="1" @checked(old('paid'))>Già incassata</label><label>Data incasso<input type="date" name="paid_on" value="{{ old('paid_on',hub_today()->toDateString()) }}" max="{{ hub_today()->toDateString() }}"></label></div>
@endif
<label class="full">Note solo per me<textarea name="admin_notes" rows="2" maxlength="5000">{{ old('admin_notes',$invoice->admin_notes) }}</textarea></label>
@if(!empty($following))<label class="full check"><input type="checkbox" name="following" value="1">Applica tipo, importo e descrizione anche alle {{ $following }} successive non incassate</label>@endif
</div><div class="form-footer"><a class="text-link" href="{{ $invoice->tenant_id ? '/clienti/'.$invoice->tenant_id : '/dashboard' }}">Annulla</a><button class="button primary">Salva</button></div></form>
@endif
@if($invoice->exists)
@if($invoice->payments->isNotEmpty())<section class="card"><div class="card-heading"><h2>Incassi</h2><form method="post" action="/fatture/{{ $invoice->id }}/incasso" data-confirm="Annullare gli incassi di questa fattura? Tornerà da incassare.">@csrf @method('DELETE')<button class="button secondary">Annulla incasso</button></form></div>
@foreach($invoice->payments as $p)<div class="row"><div class="row-main">{{ $p->paid_on->format('d/m/Y') }}</div><div class="row-amount"><strong>{{ hub_money($p->amount_cents) }}</strong></div></div>@endforeach</section>@endif
@if($invoice->remainingCents() > 0)<section class="card"><x-invoice-row :invoice="$invoice"/></section>@endif
@if($invoice->collectedCents() === 0)<form method="post" action="/fatture/{{ $invoice->id }}" data-confirm="Eliminare definitivamente?" class="danger-zone">@csrf @method('DELETE')@if(!empty($following))<label class="check"><input type="checkbox" name="following" value="1">Elimina anche le {{ $following }} successive</label>@endif<button class="button danger">Elimina fattura</button></form>@endif
@endif
</x-layout>
