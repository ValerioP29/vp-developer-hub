<?php

namespace App\Services;

use App\Models\HubSetting;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Summary;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class Income
{
    public static function estimate(int $collected, int $basisPoints): array
    {
        // Round once on each displayed aggregate, half a cent upwards, using integers only.
        $reserve = intdiv($collected, 10000) * $basisPoints + intdiv(($collected % 10000) * $basisPoints + 5000, 10000);

        return ['collected_cents' => $collected, 'reserve_cents' => $reserve, 'available_cents' => $collected - $reserve];
    }

    public function report(string $from, string $to, ?int $tenantId = null): array
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        return DB::transaction(function () use ($from, $to, $tenantId) {
            $basisPoints = HubSetting::whereKey(1)->sharedLock()->firstOrFail()->reserve_basis_points;
            // Economic writes lock these same tenant rows; every section sees consistent receipts.
            Tenant::when($tenantId, fn ($q) => $q->whereKey($tenantId))->orderBy('id')->sharedLock()->get(['id']);

            return $this->aggregate($from, $to, $tenantId, $basisPoints);
        });
    }

    private function aggregate(string $from, string $to, ?int $tenantId, int $basisPoints): array
    {
        $payments = InvoicePayment::whereNull('voided_at')->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId));
        $byClient = (clone $payments)->selectRaw('tenant_id, SUM(amount_cents) AS collected')->groupBy('tenant_id')->pluck('collected', 'tenant_id');
        $monthExpression = 'SUBSTR(CAST(paid_on AS TEXT), 1, 7)';
        $byMonth = (clone $payments)->selectRaw("$monthExpression AS period, SUM(amount_cents) AS collected")->groupByRaw($monthExpression)->pluck('collected', 'period');

        // Invoice cohort: issue date in the period; receipts through its end reduce its credit.
        // No join with individual payments: invoice totals cannot be multiplied by installments.
        $invoices = Invoice::whereDate('issued_on', '>=', $from)->whereDate('issued_on', '<=', $to)->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId));
        $received = '(SELECT COALESCE(SUM(amount_cents), 0) FROM invoice_payments WHERE invoice_payments.invoice_id = invoices.id AND invoice_payments.tenant_id = invoices.tenant_id AND voided_at IS NULL AND SUBSTR(CAST(paid_on AS TEXT), 1, 10) <= ?)';
        $billed = (clone $invoices)->selectRaw("tenant_id, SUM(total_cents) AS billed, SUM(total_cents - $received) AS outstanding", [$to])->groupBy('tenant_id')->get()->keyBy('tenant_id');
        $unreconciled = Summary::whereDoesntHave('invoice')->where(fn ($q) => $q->whereNotNull('invoice_number')->orWhereIn('status', ['invoiced', 'partially_paid', 'paid']))
            ->whereRaw('SUBSTR(CAST(COALESCE(invoice_date, month) AS TEXT), 1, 10) BETWEEN ? AND ?', [$from, $to])->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->selectRaw('tenant_id, COUNT(*) AS quantity')->groupBy('tenant_id')->pluck('quantity', 'tenant_id');
        $clients = Tenant::when($tenantId, fn ($q) => $q->whereKey($tenantId))->orderBy('name')->get()->map(function ($tenant) use ($basisPoints, $byClient, $billed, $unreconciled) {
            return ['tenant_id' => $tenant->id, 'name' => $tenant->name,
                'billed_cents' => (int) ($billed[$tenant->id]->billed ?? 0), 'outstanding_cents' => (int) ($billed[$tenant->id]->outstanding ?? 0),
                'unreconciled' => (int) ($unreconciled[$tenant->id] ?? 0)] + self::estimate((int) ($byClient[$tenant->id] ?? 0), $basisPoints);
        })->all();
        $monthly = [];
        $annualCollections = [];
        $end = CarbonImmutable::parse($to, config('hub.timezone'))->startOfMonth();
        for ($month = CarbonImmutable::parse($from, config('hub.timezone'))->startOfMonth(); $month <= $end; $month = $month->addMonth()) {
            $key = $month->format('Y-m');
            $collected = (int) ($byMonth[$key] ?? 0);
            $monthly[] = ['period' => $key] + self::estimate($collected, $basisPoints);
            $annualCollections[$month->year] = ($annualCollections[$month->year] ?? 0) + $collected;
        }
        $annual = [];
        foreach ($annualCollections as $year => $collected) {
            $annual[] = ['period' => (string) $year] + self::estimate($collected, $basisPoints);
        }

        return ['from' => $from, 'to' => $to, 'tenant_id' => $tenantId, 'basis_points' => $basisPoints,
            'totals' => self::estimate(array_sum(array_column($clients, 'collected_cents')), $basisPoints) + [
                'billed_cents' => array_sum(array_column($clients, 'billed_cents')), 'outstanding_cents' => array_sum(array_column($clients, 'outstanding_cents')),
                'unreconciled' => array_sum(array_column($clients, 'unreconciled'))],
            'clients' => $clients, 'monthly' => $monthly, 'annual' => $annual];
    }
}
