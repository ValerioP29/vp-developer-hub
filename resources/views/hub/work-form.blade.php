<x-layout title="Modifica lavoro">
<div class="page-heading"><div><h1>Modifica lavoro</h1><p class="muted">{{ $log->client->name }}</p></div></div>
<form method="post" action="/lavori/{{ $log->id }}" class="card form-card">@csrf @method('PUT')<div class="form-grid">
<label>Data<input type="date" name="done_on" value="{{ old('done_on',$log->done_on->toDateString()) }}" required></label>
<label>Ore (facoltative)<input name="hours" inputmode="decimal" value="{{ old('hours',$log->minutes ? rtrim(rtrim(number_format($log->minutes/60,2,',',''),'0'),',') : '') }}"></label>
<label class="full">Lavoro svolto<textarea name="description" rows="5" required maxlength="5000">{{ old('description',$log->description) }}</textarea></label>
</div><div class="form-footer"><a class="text-link" href="/clienti/{{ $log->tenant_id }}#lavori">Annulla</a><button class="button primary">Salva</button></div></form>
<form method="post" action="/lavori/{{ $log->id }}" data-confirm="Eliminare questo lavoro?" class="danger-zone">@csrf @method('DELETE')<button class="button danger">Elimina lavoro</button></form>
</x-layout>
