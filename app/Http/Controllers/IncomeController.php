<?php

namespace App\Http\Controllers;

use App\Models\HubSetting;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Summary;
use App\Models\Tenant;
use App\Services\Audit;
use App\Services\Income;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IncomeController extends Controller
{
    private function allowed(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'period' => 'nullable|in:month,year,custom,all',
            'month' => 'nullable|date_format:Y-m|after_or_equal:1900-01|before_or_equal:2100-12',
            'year' => 'nullable|integer|min:1900|max:2100',
            'from' => 'required_if:period,custom|nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:2100-12-31',
            'to' => 'required_if:period,custom|nullable|date_format:Y-m-d|after_or_equal:from|before_or_equal:2100-12-31',
            'tenant_id' => 'nullable|integer|min:1',
        ]);
        $period = $data['period'] ?? 'month';
        $tenantId = ! empty($data['tenant_id']) ? Tenant::findOrFail($data['tenant_id'])->id : null;
        $month = CarbonImmutable::parse(($data['month'] ?? now(config('hub.timezone'))->format('Y-m')).'-01', config('hub.timezone'));
        [$from, $to] = match ($period) {
            'custom' => [$data['from'], $data['to']],
            'year' => [($data['year'] ?? $month->year).'-01-01', ($data['year'] ?? $month->year).'-12-31'],
            'all' => $this->allDates($tenantId),
            default => [$month->toDateString(), $month->endOfMonth()->toDateString()],
        };

        return [$from, $to, $tenantId];
    }

    private function allDates(?int $tenantId): array
    {
        $dates = [now(config('hub.timezone'))->toDateString()];
        foreach ([[InvoicePayment::class, 'paid_on'], [Invoice::class, 'issued_on'], [Summary::class, 'COALESCE(invoice_date, month)']] as [$model, $column]) {
            $bounds = $model::when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))->selectRaw("MIN($column) AS first_date, MAX($column) AS last_date")->first();
            $dates[] = $bounds->first_date ? substr($bounds->first_date, 0, 10) : null;
            $dates[] = $bounds->last_date ? substr($bounds->last_date, 0, 10) : null;
        }
        $dates = array_filter($dates);

        return [min($dates), max($dates)];
    }

    public function index(Request $request, Income $income)
    {
        $this->allowed();
        $report = $income->report(...$this->filters($request));
        $tenants = Tenant::orderBy('name')->get();

        return view('hub.income', compact('report', 'tenants'));
    }

    public function csv(Request $request, Income $income)
    {
        $this->allowed();
        $report = $income->report(...$this->filters($request));

        return response()->streamDownload(function () use ($report) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            $row = function (array $values) use ($stream) {
                $safe = array_map(fn ($v) => preg_match('/^[\s]*[=+\-@\t\r]/u', (string) $v) ? "'".$v : $v, $values);
                fputcsv($stream, $safe, ';', '"', '');
            };
            $row(['Dal', $report['from'], 'Al', $report['to'], 'Cliente ID', $report['tenant_id'] ?? 'Tutti', 'Percentuale (punti base)', $report['basis_points']]);
            $row(['Importi in centesimi. Accantonamento prudenziale stimato, non calcolo fiscale definitivo.']);
            $row(['Sezione', 'Cliente ID', 'Cliente / periodo', 'Incassi lordi cents', 'Accantonamento stimato cents', 'Disponibile stimato cents', 'Fatturato cents (emissione nel periodo)', 'Crediti cents (stesse fatture, al termine del periodo)', 'Riferimenti non riconciliati']);
            $values = fn ($r) => [$r['collected_cents'], $r['reserve_cents'], $r['available_cents'], $r['billed_cents'] ?? '', $r['outstanding_cents'] ?? '', $r['unreconciled'] ?? ''];
            $row(['Totale', '', 'Tutti i clienti selezionati', ...$values($report['totals'])]);
            foreach ($report['clients'] as $client) {
                $row(['Cliente', $client['tenant_id'], $client['name'], ...$values($client)]);
            }
            foreach (['monthly' => 'Mese', 'annual' => 'Anno'] as $key => $label) {
                foreach ($report[$key] as $point) {
                    $row([$label, '', $point['period'], ...$values($point)]);
                }
            }
            fclose($stream);
        }, 'VP-Hub-entrate-'.$report['from'].'-'.$report['to'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function settings()
    {
        $this->allowed();
        $basisPoints = HubSetting::reserveBasisPoints();

        return view('hub.settings', compact('basisPoints'));
    }

    public function updateSettings(Request $request)
    {
        $this->allowed();
        $data = $request->validate(['reserve_percent' => 'required|regex:/^\d{1,3}(\.\d{1,2})?$/|numeric|min:0|max:100']);
        [$whole, $decimal] = array_pad(explode('.', (string) $data['reserve_percent'], 2), 2, '');
        $basisPoints = (int) $whole * 100 + (int) str_pad($decimal, 2, '0');
        DB::transaction(function () use ($basisPoints) {
            $setting = HubSetting::whereKey(1)->lockForUpdate()->firstOrFail();
            $before = $setting->getAttributes();
            $setting->update(['reserve_basis_points' => $basisPoints]);
            Audit::record('updated', $setting, $before, $setting->getAttributes());
        });

        return redirect('/admin/settings')->with('notice', 'Percentuale di accantonamento aggiornata.');
    }
}
