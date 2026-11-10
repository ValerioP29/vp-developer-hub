<section class="card padded mt-6 income-summary" aria-label="Riepilogo entrate e accantonamenti">
<div class="card-heading"><h2>Entrate e accantonamenti</h2><a class="text-link" href="{{ '/income?'.http_build_query(['period'=>'custom','from'=>$income['from'],'to'=>$income['to'],'tenant_id'=>$income['tenant_id']]) }}">Consulta il dettaglio →</a></div>
<div class="stat-grid">
<x-stat label="Incassi lordi effettivi" :value="hub_money($income['totals']['collected_cents'])" icon="wallet" detail="Per data effettiva di pagamento"/>
<x-stat label="Accantonamento stimato" :value="hub_money($income['totals']['reserve_cents'])" icon="wallet" :detail="number_format($income['basis_points']/100,2,',','.').' % degli incassi'"/>
<x-stat label="Disponibile stimato" :value="hub_money($income['totals']['available_cents'])" icon="wallet" detail="Incassi meno accantonamento stimato"/>
<x-stat label="Totale fatturato" :value="hub_money($income['totals']['billed_cents'])" icon="file" detail="Fatture emesse nel periodo"/>
<x-stat label="Crediti ancora da incassare" :value="hub_money($income['totals']['outstanding_cents'])" icon="file" detail="Stesse fatture, al termine del periodo"/>
</div>
<p class="footnote">Accantonamento prudenziale scelto dall’amministratore, non calcolo fiscale definitivo della partita IVA forfettaria. Il disponibile stimato non rappresenta il netto fiscale effettivo né il saldo bancario. Incassi e fatturato seguono date diverse: anche gli acconti su fatture di altri periodi sono inclusi negli incassi.</p>
@if($income['totals']['unreconciled'])<p class="warning-text" role="status">{{ $income['totals']['unreconciled'] }} riferimenti storici non riconciliati nel periodo: mancano fatture collegate e movimenti verificati. Esclusi dai totali. <a class="text-link" href="/billing">Verifica nei consuntivi →</a></p>@endif
</section>
