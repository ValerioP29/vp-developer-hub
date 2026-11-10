<x-layout title="Impostazioni amministrative">
<div class="page-heading"><div><h1>Impostazioni amministrative</h1><p>Preferenze globali riservate al Super Admin.</p></div></div>
<section class="card padded">
<h2>Accantonamento prudenziale</h2>
<p>La percentuale si applica solo agli incassi effettivi del registro fatture. È una stima scelta dall’amministratore, non un calcolo fiscale definitivo della partita IVA forfettaria.</p>
<form class="stack" method="post" action="/admin/settings">@csrf @method('put')
<label>Percentuale di accantonamento (%)<input name="reserve_percent" type="number" step="0.01" min="0" max="100" required value="{{ old('reserve_percent', sprintf('%d.%02d', intdiv($basisPoints, 100), $basisPoints % 100)) }}"></label>
<p class="footnote">Predefinita: 30%. La modifica ricalcola le stime visualizzate anche per i periodi precedenti; fatture, incassi e condizioni storiche restano invariati. Arrotondamento al centesimo su ogni aggregato visualizzato.</p>
<button class="button primary">Salva impostazioni</button> <a class="text-link" href="/income">Entrate e accantonamenti →</a>
</form>
</section>
</x-layout>
