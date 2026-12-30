<?php

namespace App\Services;

use App\Models\HubSetting;
use App\Models\Invoice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Tutti i conti del gestionale. Principio di cassa: conta la data d'incasso, non quella della fattura.
 */
class Figures
{
    public readonly int $basisPoints;

    public readonly CarbonImmutable $today;

    /** @var Collection<int, Invoice> */
    public readonly Collection $invoices;

    /** Incassi con cliente e tipo della fattura. */
    private readonly Collection $receipts;

    public function __construct(?int $clientId = null)
    {
        $this->basisPoints = HubSetting::reserveBasisPoints();
        $this->today = hub_today();
        $this->invoices = Invoice::with(['payments', 'client'])->when($clientId, fn ($q) => $q->where('tenant_id', $clientId))
            ->orderBy('issued_on')->orderBy('id')->get();
        $this->receipts = $this->invoices->flatMap(fn (Invoice $i) => $i->payments->map(fn ($p) => [
            'client' => $i->tenant_id, 'kind' => $i->kind, 'date' => $p->paid_on->toDateString(), 'cents' => $p->amount_cents,
        ]))->values();
    }

    /** Quota da mettere da parte per le tasse, arrotondata al centesimo. */
    public function reserve(int $cents): int
    {
        return intdiv($cents * $this->basisPoints + 5000, 10000);
    }

    /** Riquadri: incassato, tasse, netto, da incassare, scaduto. $year null = da sempre. */
    public function totals(?int $year, ?int $clientId = null): array
    {
        $collected = (int) $this->receiptsOf($year, $clientId)->sum('cents');
        $open = $this->open($year)->when($clientId, fn ($c) => $c->where('tenant_id', $clientId));
        $end = $this->today->endOfYear()->toDateString();

        return [
            'collected' => $collected,
            'reserve' => $this->reserve($collected),
            'net' => $collected - $this->reserve($collected),
            'open' => (int) $open->sum(fn ($i) => $i->remainingCents()),
            'overdue' => (int) $open->filter(fn ($i) => $i->status() === 'overdue')->sum(fn ($i) => $i->remainingCents()),
            'later' => (int) $open->filter(fn ($i) => $i->expectedOn()->toDateString() > $end)->sum(fn ($i) => $i->remainingCents()),
        ];
    }

    /** Fatture non saldate, dalla più vicina. Per un anno passato soltanto quelle attese entro la sua fine. */
    public function open(?int $year = null): Collection
    {
        return $this->invoices->filter(fn ($i) => $i->remainingCents() > 0
            && ($year === null || $year >= $this->today->year || $i->expectedOn()->year <= $year))
            ->sortBy(fn ($i) => $i->expectedOn()->toDateString())->values();
    }

    /** Fatture da mostrare per l'anno scelto; nell'anno in corso anche tutte quelle ancora aperte. */
    public function invoicesOf(?int $year): Collection
    {
        return $this->invoices->filter(fn ($i) => $year === null
            || $i->issued_on->year === $year || $i->expectedOn()->year === $year
            || $i->payments->contains(fn ($p) => $p->paid_on->year === $year)
            || ($year === $this->today->year && $i->remainingCents() > 0))
            ->sortByDesc(fn ($i) => $i->expectedOn()->toDateString().str_pad($i->id, 10, '0', STR_PAD_LEFT))->values();
    }

    public function years(): array
    {
        $years = $this->receipts->map(fn ($r) => (int) substr($r['date'], 0, 4))
            ->merge($this->invoices->map(fn ($i) => $i->issued_on->year))->push($this->today->year)
            ->filter(fn ($y) => $y <= $this->today->year);

        return $years->unique()->sortDesc()->values()->all();
    }

    public function byKind(int $year): array
    {
        $receipts = $this->receiptsOf($year);

        return collect(Invoice::KINDS)->map(fn ($label, $kind) => (int) $receipts->where('kind', $kind)->sum('cents'))->all();
    }

    public function byClient(int $year): array
    {
        return $this->receiptsOf($year)->groupBy('client')->map(fn ($r) => (int) $r->sum('cents'))->sortDesc()->all();
    }

    /** Dodici mesi: incassato per tipo e ancora da incassare. */
    public function monthly(int $year): array
    {
        $months = [];
        $open = $this->open($year);
        foreach (range(1, 12) as $m) {
            $key = sprintf('%d-%02d', $year, $m);
            $receipts = $this->receipts->filter(fn ($r) => str_starts_with($r['date'], $key));
            $row = ['label' => CarbonImmutable::create($year, $m)->locale('it')->translatedFormat('M')];
            foreach (array_keys(Invoice::KINDS) as $kind) {
                $row[$kind] = (int) $receipts->where('kind', $kind)->sum('cents');
            }
            $row['collected'] = (int) $receipts->sum('cents');
            $row['open'] = (int) $open->filter(fn ($i) => $i->expectedOn()->format('Y-m') === $key)->sum(fn ($i) => $i->remainingCents());
            $months[] = $row;
        }

        return $months;
    }

    /**
     * Lavoro continuativo attivo: media mensile fatturata per cliente e tipo negli ultimi 12 mesi,
     * contati dalla prima fattura. Escluso chi non fattura da oltre tre mesi e i clienti archiviati.
     */
    public function recurring(): array
    {
        $month = $this->today->startOfMonth();
        $lines = [];
        $groups = $this->invoices->filter(fn ($i) => $i->isRecurring() && $i->client->isActive())->groupBy(fn ($i) => $i->tenant_id.'|'.$i->kind);
        foreach ($groups as $invoices) {
            $window = $invoices->filter(fn ($i) => $i->issued_on->toDateString() >= $month->subMonths(11)->toDateString()
                && $i->issued_on->toDateString() <= $month->endOfMonth()->toDateString());
            $future = $invoices->filter(fn ($i) => $i->issued_on->toDateString() > $month->endOfMonth()->toDateString());
            $rate = 0;
            if ($window->isNotEmpty() && ($window->last()->issued_on->toDateString() >= $month->subMonths(3)->toDateString())) {
                $first = $window->first()->issued_on;
                // Se il mese in corso non è ancora fatturato non abbassa la media.
                $last = $window->last()->issued_on->format('Y-m') === $month->format('Y-m') ? $month : $month->subMonth();
                $count = max(1, ($last->year - $first->year) * 12 + $last->month - $first->month + 1);
                $rate = intdiv((int) $window->sum('total_cents'), $count);
            }
            if ($rate || $future->isNotEmpty()) {
                $lines[] = ['client' => $invoices->first()->client, 'kind' => $invoices->first()->kind, 'rate' => $rate, 'invoices' => $invoices];
            }
        }

        return collect($lines)->sortByDesc('rate')->values()->all();
    }

    /** Previsione d'incasso: quello che c'è già più il continuativo che prosegue. */
    public function forecast(int $year): array
    {
        $recurring = 0;
        $lines = [];
        if ($year <= $this->today->year) {
            $collected = (int) $this->receiptsOf($year)->sum('cents');
            $open = (int) $this->invoices->filter(fn ($i) => $i->remainingCents() > 0 && $i->expectedOn()->year <= $year)->sum(fn ($i) => $i->remainingCents());
            if ($year === $this->today->year) {
                foreach ($this->recurring() as $line) {
                    $issued = $line['invoices']->map(fn ($i) => $i->issued_on->format('Y-m'))->all();
                    for ($m = $this->today->month; $m <= 12; $m++) {
                        $recurring += in_array(sprintf('%d-%02d', $year, $m), $issued, true) ? 0 : $line['rate'];
                    }
                }
            }

            return ['collected' => $collected, 'open' => $open, 'recurring' => $recurring, 'one_off' => 0, 'lines' => [], 'total' => $collected + $open + $recurring];
        }
        foreach ($this->recurring() as $line) {
            $scheduled = (int) $line['invoices']->filter(fn ($i) => $i->expectedOn()->year === $year)->sum(fn ($i) => $i->remainingCents());
            $amount = max($scheduled, $line['rate'] * 12);
            if ($amount) {
                $lines[] = $line + ['amount' => $amount];
                $recurring += $amount;
            }
        }
        $since = $this->today->subYear()->toDateString();
        $lastYear = (int) $this->receipts->filter(fn ($r) => $r['kind'] === 'development' && $r['date'] > $since)->sum('cents');
        $scheduled = (int) $this->invoices->filter(fn ($i) => ! $i->isRecurring() && $i->expectedOn()->year === $year)->sum(fn ($i) => $i->remainingCents());
        $oneOff = max($lastYear, $scheduled);

        return ['collected' => 0, 'open' => 0, 'recurring' => $recurring, 'one_off' => $oneOff, 'lines' => $lines, 'total' => $recurring + $oneOff];
    }

    /** Cosa manca all'obiettivo, tradotto in numeri concreti. */
    public function plan(int $year, int $target, array $forecast): array
    {
        $months = $year === $this->today->year ? 13 - $this->today->month : 12;
        $gap = max(0, $target - $forecast['total']);
        $rates = collect($this->recurring())->pluck('rate')->filter();
        $rate = (int) round($rates->avg() ?? 0);
        $since = $this->today->subYear()->toDateString();
        $project = (int) round($this->invoices->filter(fn ($i) => ! $i->isRecurring() && $i->issued_on->toDateString() > $since
            && $i->issued_on->toDateString() <= $this->today->toDateString())->avg('total_cents') ?? 0);

        return [
            'gap' => $gap, 'months' => $months, 'gap_monthly' => (int) ceil($gap / $months), 'target_monthly' => intdiv($target, 12),
            'rate' => $rate, 'recurring_needed' => $rate ? (int) ceil($gap / ($rate * $months)) : null,
            'project' => $project, 'projects_needed' => $project ? (int) ceil($gap / $project) : null,
        ];
    }

    private function receiptsOf(?int $year, ?int $clientId = null): Collection
    {
        return $this->receipts->filter(fn ($r) => ($year === null || (int) substr($r['date'], 0, 4) === $year)
            && ($clientId === null || $r['client'] === $clientId));
    }
}
