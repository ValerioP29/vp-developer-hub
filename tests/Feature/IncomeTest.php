<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\HubSetting;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\Billing;
use App\Services\Income;
use App\Services\Invoicing;
use Illuminate\Support\Str;

class IncomeTest extends HubTestCase
{
    private function invoice(?int $tenantId = null, string $date = '2026-09-01', string $total = '4800'): Invoice
    {
        return app(Invoicing::class)->saveInvoice(['tenant_id' => $tenantId ?? $this->tenant->id, 'number' => (string) Str::uuid(), 'issued_on' => $date, 'total' => $total]);
    }

    private function receipt(Invoice $invoice, string $amount, string $date): InvoicePayment
    {
        return app(Invoicing::class)->payment($invoice, ['amount' => $amount, 'paid_on' => $date, 'request_key' => (string) Str::uuid()]);
    }

    private function report(string $from = '2026-09-01', string $to = '2026-10-31', ?int $tenantId = null): array
    {
        return app(Income::class)->report($from, $to, $tenantId);
    }

    public function test_actual_partial_collection_is_the_only_basis_for_reserve_and_dashboard(): void
    {
        $invoice = $this->invoice();
        $this->receipt($invoice, '1300', '2026-10-01');
        $totals = $this->report()['totals'];
        $this->assertSame(['collected_cents' => 130000, 'reserve_cents' => 39000, 'available_cents' => 91000, 'billed_cents' => 480000, 'outstanding_cents' => 350000, 'unreconciled' => 0], $totals);
        $this->get('/income?period=custom&from=2026-09-01&to=2026-10-31')->assertOk()->assertSee('390,00')->assertSee('910,00')->assertSee('3.500,00')->assertSee('non calcolo fiscale definitivo');
        $this->get('/dashboard?month=2026-10')->assertOk()->assertViewHas('income', fn ($r) => $r['totals']['collected_cents'] === 130000)->assertSee('Accantonamento stimato');
        $this->assertSame(0, $this->preview()['total_cents']);
    }

    public function test_multiple_clients_deposits_and_balances_are_counted_once_and_not_multiplied(): void
    {
        $alpha = $this->invoice();
        $beta = $this->invoice($this->other->id, total: '1000');
        $this->receipt($alpha, '1300', '2026-09-01');
        $this->receipt($alpha, '3500', '2026-10-01');
        $this->receipt($beta, '200', '2026-10-02');
        $r = $this->report();
        $this->assertSame(500000, $r['totals']['collected_cents']);
        $this->assertSame(580000, $r['totals']['billed_cents']);
        $this->assertSame(80000, $r['totals']['outstanding_cents']);
        $this->assertSame(480000, $r['clients'][0]['collected_cents']);
        $this->assertSame(20000, $r['clients'][1]['collected_cents']);
        $this->assertSame(20000, $this->report(tenantId: $this->other->id)['totals']['collected_cents']);
        $this->get('/income?period=year&year=2026&tenant_id='.$this->other->id)->assertOk()->assertViewHas('report', fn ($r) => count($r['clients']) === 1 && $r['totals']['collected_cents'] === 20000);
    }

    public function test_payment_date_boundaries_early_deposits_and_yearly_aggregations(): void
    {
        $invoice = $this->invoice(date: '2026-01-10');
        $this->receipt($invoice, '100', '2025-12-31');
        $this->receipt($invoice, '200', '2026-01-01');
        $this->receipt($invoice, '300', '2026-01-31');
        $this->receipt($invoice, '400', '2026-02-01');
        $r = $this->report('2025-12-31', '2026-02-01');
        $this->assertSame([10000, 90000], array_column($r['annual'], 'collected_cents'));
        $this->assertSame([10000, 50000, 40000], array_column($r['monthly'], 'collected_cents'));
        $this->assertSame(380000, $r['totals']['outstanding_cents']);
        $this->get('/income?period=month&month=2026-01')->assertOk()->assertViewHas('report', fn ($r) => $r['totals']['collected_cents'] === 50000 && $r['totals']['outstanding_cents'] === 420000);
        $this->get('/income?period=year&year=2025')->assertOk()->assertViewHas('report', fn ($r) => $r['totals']['collected_cents'] === 10000 && $r['totals']['billed_cents'] === 0);
        $this->get('/income?period=all')->assertOk()->assertViewHas('report', fn ($r) => $r['totals']['collected_cents'] === 100000);
    }

    public function test_corrections_move_receipts_between_months_and_voids_remove_them(): void
    {
        $invoice = $this->invoice();
        $payment = $this->receipt($invoice, '1300', '2026-09-30');
        $this->put('/invoices/'.$invoice->id.'/payments/'.$payment->id, ['amount' => '1200.01', 'paid_on' => '2026-10-01', 'version' => 1, 'correction_reason' => 'Data e importo corretti'])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->report('2026-09-01', '2026-09-30')['totals']['collected_cents']);
        $r = $this->report();
        $this->assertSame(120001, $r['totals']['collected_cents']);
        $this->assertSame(36000, $r['totals']['reserve_cents']);
        $this->assertSame(359999, $r['totals']['outstanding_cents']);
        $this->put('/invoices/'.$invoice->id.'/payments/'.$payment->id, ['void' => 1, 'version' => 2, 'correction_reason' => 'Annullamento verificato'])->assertSessionHasNoErrors();
        $r = $this->report();
        $this->assertSame(0, $r['totals']['collected_cents']);
        $this->assertSame(480000, $r['totals']['outstanding_cents']);
        $this->assertDatabaseCount('invoice_payments', 1);
    }

    public function test_configurable_percentage_is_persistent_audited_and_does_not_change_receipts(): void
    {
        $invoice = $this->invoice();
        $payment = $this->receipt($invoice, '1300.01', '2026-10-01');
        $before = $payment->fresh()->getRawOriginal();
        $this->get('/admin/settings')->assertOk()->assertSee('30.00');
        foreach (['0' => 0, '100' => 10000, '27.55' => 2755] as $percent => $bp) {
            $this->put('/admin/settings', ['reserve_percent' => (string) $percent])->assertSessionHasNoErrors()->assertRedirect('/admin/settings');
            $this->assertSame($bp, HubSetting::reserveBasisPoints());
            $expected = Income::estimate(130001, $bp);
            $this->assertSame($expected['reserve_cents'], $this->report()['totals']['reserve_cents']);
        }
        $this->assertSame(35815, $this->report()['totals']['reserve_cents']);
        $this->assertSame($before, $payment->fresh()->getRawOriginal());
        $this->assertSame(3, AuditLog::where('subject_type', 'HubSetting')->where('user_id', $this->admin->id)->count());
        $this->get('/admin/settings')->assertSee('27.55');
        foreach (['-1', '100.01', '30.001', '3e1', '30,00', ['30']] as $invalid) {
            $this->put('/admin/settings', ['reserve_percent' => $invalid])->assertSessionHasErrors('reserve_percent');
        }
        $this->assertSame(2755, HubSetting::reserveBasisPoints());
        $this->assertSame(['collected_cents' => 1, 'reserve_cents' => 1, 'available_cents' => 0], Income::estimate(1, 5000));
    }

    public function test_legacy_paid_states_are_flagged_without_inferred_money_or_snapshot_changes(): void
    {
        $this->activate('2026-09');
        $summary = app(Billing::class)->finalize($this->tenant->id, '2026-09');
        $summary->update(['status' => 'paid', 'invoice_number' => 'LEGACY-1', 'invoice_date' => '2026-09-30', 'paid_on' => '2026-10-01']);
        $before = $summary->fresh()->getRawOriginal();
        $r = $this->report();
        $this->assertSame(1, $r['totals']['unreconciled']);
        $this->assertSame(0, $r['totals']['collected_cents']);
        $this->assertSame(0, $r['totals']['billed_cents']);
        $this->get('/income?period=year&year=2026')->assertOk()->assertSee('riferimenti storici non riconciliati');
        $this->assertSame($before, $summary->fresh()->getRawOriginal());
        $this->assertDatabaseCount('invoice_payments', 0);
        $this->post('/invoices', ['tenant_id' => $this->tenant->id, 'summary_id' => $summary->id, 'number' => 'LEGACY-1', 'issued_on' => '2026-09-30', 'total' => '150', 'confirm_legacy_payment' => 1])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->report()['totals']['unreconciled']);
        $this->assertSame(15000, $this->report()['totals']['collected_cents']);
        $this->assertSame($before['snapshot'], $summary->fresh()->getRawOriginal('snapshot'));
    }

    public function test_csv_uses_same_filters_integers_and_escapes_customer_formulas(): void
    {
        $this->tenant->update(['name' => '=FORMULA']);
        $invoice = $this->invoice();
        $this->receipt($invoice, '1300', '2026-10-01');
        $this->receipt($this->invoice($this->other->id), '200', '2026-10-01');
        $csv = $this->get('/income/csv?period=month&month=2026-10&tenant_id='.$this->tenant->id)->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringContainsString("'=FORMULA", $csv);
        $this->assertStringContainsString('130000;39000;91000', $csv);
        $this->assertStringNotContainsString('Beta Demo', $csv);
        $this->assertStringContainsString('Mese;;2026-10;130000', $csv);
        $this->assertStringContainsString('Anno;;2026;130000', $csv);
    }

    public function test_clients_and_guests_have_no_access_or_dashboard_visibility(): void
    {
        foreach ([$this->client, $this->otherClient] as $user) {
            $this->actingAs($user);
            foreach (['/income', '/income/csv', '/admin/settings'] as $url) {
                $this->get($url)->assertForbidden();
            }
            $this->put('/admin/settings', ['reserve_percent' => '0'])->assertForbidden();
            $this->get('/dashboard')->assertOk()->assertDontSee('Entrate e accantonamenti')->assertDontSee('Accantonamento stimato')->assertDontSee('/admin/settings');
        }
        auth()->logout();
        foreach (['/income', '/income/csv', '/admin/settings'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_invalid_filters_and_empty_period(): void
    {
        foreach (['period=custom', 'period=custom&from=2026-10-01&to=2026-09-01', 'period=year&year=bad', 'month=2026-13', 'tenant_id[]=1', 'period=unknown', 'from[]=2026-01-01'] as $query) {
            $this->getJson('/income?'.$query)->assertUnprocessable();
            $this->getJson('/income/csv?'.$query)->assertUnprocessable();
        }
        $this->get('/income?tenant_id=999999')->assertNotFound();
        $this->get('/income?period=year&year=2024')->assertOk()->assertViewHas('report', fn ($r) => $r['totals']['collected_cents'] === 0 && count($r['monthly']) === 12);
    }

    public function test_settings_migration_is_additive_and_preserves_economic_records(): void
    {
        $invoice = $this->invoice();
        $this->receipt($invoice, '1300', '2026-10-01');
        $before = $this->report();
        $migration = require database_path('migrations/2026_11_10_000500_income_settings.php');
        $migration->down();
        $migration->up();
        $this->assertSame($before, $this->report());
        $this->assertDatabaseCount('invoice_payments', 1);
    }
}
