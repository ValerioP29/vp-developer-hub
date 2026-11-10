<div class="full-width"><p class="footnote">Facoltativo: indica il monte settimanale e distribuiscilo in minuti sui giorni. 4 ore = 240 minuti; lunedì–giovedì = 960 minuti settimanali. Il calendario conta tutte le date selezionate, comprese festività: non applica assenze o riduzioni automatiche.</p><div class="form-grid">
@foreach([1=>'Lunedì',2=>'Martedì',3=>'Mercoledì',4=>'Giovedì',5=>'Venerdì',6=>'Sabato',7=>'Domenica'] as $day=>$label)
<label>{{ $label }} (minuti)<input type="number" min="0" max="1440" name="work_schedule[{{ $day }}]" value="{{ old('work_schedule.'.$day,$record->work_schedule[$day]??0) }}"></label>
@endforeach
</div></div>
