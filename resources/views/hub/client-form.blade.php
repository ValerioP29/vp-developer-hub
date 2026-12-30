<x-layout :title="$client->exists ? 'Modifica cliente' : 'Nuovo cliente'">
<div class="page-heading"><h1>{{ $client->exists ? $client->name : 'Nuovo cliente' }}</h1></div>
<form method="post" action="{{ $client->exists ? '/clienti/'.$client->id : '/clienti' }}" class="card form-card">@csrf @if($client->exists) @method('PUT') @endif
<div class="form-grid">
<label class="full">Nome o ragione sociale<input name="name" value="{{ old('name',$client->name) }}" required maxlength="180" @if(!$client->exists) autofocus @endif></label>
<label>Referente<input name="contact_name" value="{{ old('contact_name',$client->contact_name) }}"></label>
<label>Email<input type="email" name="email" value="{{ old('email',$client->email) }}"></label>
<label>Telefono<input name="phone" value="{{ old('phone',$client->phone) }}"></label>
<label>Partita IVA<input name="vat_number" value="{{ old('vat_number',$client->vat_number) }}"></label>
<label>Codice fiscale<input name="tax_code" value="{{ old('tax_code',$client->tax_code) }}"></label>
<label>Indirizzo<input name="address" value="{{ old('address',$client->address) }}"></label>
@if($client->exists)<label class="full">Stato<select name="status"><option value="active" @selected(old('status',$client->status)==='active')>Attivo</option><option value="archived" @selected(old('status',$client->status)!=='active')>Archiviato (non ci lavoro più)</option></select></label>@else<input type="hidden" name="status" value="active">@endif
</div><div class="form-footer"><a class="text-link" href="{{ $client->exists ? '/clienti/'.$client->id : '/clienti' }}">Annulla</a><button class="button primary">Salva</button></div></form>
</x-layout>
