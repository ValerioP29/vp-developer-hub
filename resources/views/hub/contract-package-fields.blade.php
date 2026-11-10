<div class="full-width"><h2>Pacchetti extra facoltativi</h2><p class="footnote">Fino a 10 condizioni personalizzate, separate dal canone. Lascia vuote le righe inutilizzate; per rimuovere una riga svuota tutti i suoi campi. Prezzo in euro, ad esempio 130.00. Nessun acquisto o addebito automatico: occorre un’approvazione mensile. Il costo è proporzionale al tempo registrato entro i limiti.</p>
@for($i=0;$i<10;$i++)<div class="form-grid">
<label>Nome extra {{ $i+1 }}<input name="extra_packages[{{ $i }}][name]" maxlength="180" value="{{ old('extra_packages.'.$i.'.name',$record->extra_packages[$i]['name']??'') }}"></label>
<label>Durata (minuti)<input type="number" min="1" max="100000" name="extra_packages[{{ $i }}][minutes]" value="{{ old('extra_packages.'.$i.'.minutes',$record->extra_packages[$i]['minutes']??'') }}"></label>
@php($price = $record->extra_packages[$i]['price_cents'] ?? null)
<label>Prezzo (€)<input type="number" step="0.01" min="0.01" max="1000000" name="extra_packages[{{ $i }}][price]" value="{{ old('extra_packages.'.$i.'.price', $price === null ? '' : sprintf('%d.%02d', intdiv($price, 100), $price % 100)) }}"></label>
</div>@endfor</div>
