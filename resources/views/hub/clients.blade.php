<x-layout title="Clienti">
<div class="page-heading"><h1>Clienti</h1><a class="button secondary" href="/clienti/nuovo"><x-icon name="plus"/>Nuovo cliente</a></div>
<section class="card">@forelse($clients as $client)
@php($t = $figures->totals($year, $client->id))
<a class="row client-row" href="/clienti/{{ $client->id }}"><div class="row-main"><strong>{{ $client->name }}</strong><small>{{ $client->isActive() ? ($client->contact_name ?: $client->email) : 'Archiviato' }}</small></div>
<div class="row-amount"><strong>{{ hub_money($t['collected']) }}</strong><small>incassato {{ $year }}</small></div><div class="row-amount"><strong>{{ hub_money($t['open']) }}</strong><small>da incassare</small>@if($t['overdue'])<small class="late">{{ hub_money($t['overdue']) }} scaduti</small>@endif</div></a>
@empty<x-empty text="Inserisci il primo cliente per iniziare."/>@endforelse</section>
</x-layout>
