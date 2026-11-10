<div class="form-grid">
<label>Importo (€) *<input type="number" name="amount" step="0.01" min="0.01" max="1000000" required value="{{ $payment?number_format($payment->amount_cents/100,2,'.',''):old('amount') }}"></label>
<label>Data incasso effettiva *<input type="date" name="paid_on" required value="{{ $payment?$payment->paid_on->format('Y-m-d'):old('paid_on',now(config('hub.timezone'))->toDateString()) }}"></label>
<label>Metodo<input name="method" maxlength="100" value="{{ $payment?->method }}" placeholder="Es. bonifico"></label>
<label>Riferimento operazione<input name="reference" maxlength="180" value="{{ $payment?->reference }}"></label>
<label>Note<textarea name="notes" maxlength="10000">{{ $payment?->notes }}</textarea></label>
</div>
<details><summary>Conferma un incasso distinto con stesso importo e data</summary><label class="check-label"><input type="checkbox" name="allow_duplicate" value="1">Ho verificato che si tratta di due operazioni distinte</label><label>Motivazione<textarea name="duplicate_reason" maxlength="2000"></textarea></label><p class="footnote">Lo stesso riferimento operazione non può essere riutilizzato sulla fattura.</p></details>
