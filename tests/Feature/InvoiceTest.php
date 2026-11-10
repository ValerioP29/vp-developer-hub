<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\Billing;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class InvoiceTest extends HubTestCase
{
    private function invoice(array $overrides = []): Invoice
    {
        $this->post('/invoices', array_replace(['tenant_id' => $this->tenant->id, 'number' => 'TEST-2026/1', 'issued_on' => '2026-09-01', 'total' => '4800.00', 'admin_notes' => 'RISERVATO_FATTURA'], $overrides))->assertSessionHasNoErrors()->assertRedirect();

        return Invoice::latest('id')->firstOrFail();
    }

    private function receipt(Invoice $invoice, string $amount, array $overrides = []): array
    {
        $data = array_replace(['amount' => $amount, 'paid_on' => '2026-10-01', 'request_key' => (string) Str::uuid()], $overrides);
        $this->post('/invoices/'.$invoice->id.'/payments', $data)->assertSessionHasNoErrors()->assertRedirect('/invoices/'.$invoice->id);

        return $data;
    }

    public function test_invoice_without_payments_and_first_partial_collection(): void
    {
        $invoice = $this->invoice();
        $this->assertSame('unpaid', $invoice->paymentStatus());
        $this->assertSame(480000, $invoice->remainingCents());
        $this->receipt($invoice, '1300.00');
        $this->assertSame('partial', $invoice->fresh()->paymentStatus());
        $this->assertSame(350000, $invoice->fresh()->remainingCents());
        $this->get('/invoices/'.$invoice->id)->assertOk()->assertSee('Parzialmente pagata')->assertSee('3.500,00')->assertSee('27,08 %')->assertSee('RISERVATO_FATTURA');
        $this->get('/invoices')->assertOk()->assertSee('4.800,00')->assertSee('1.300,00');
        $this->assertSame(0, $this->preview()['total_cents']);
    }

    public function test_multiple_installments_and_full_payment_update_only_summary_metadata(): void
    {
        $this->activate('2026-09');
        $summary = app(Billing::class)->finalize($this->tenant->id, '2026-09');
        $snapshot = $summary->snapshot;
        $invoice = $this->invoice(['summary_id' => $summary->id]);
        $this->assertSame('invoiced', $summary->fresh()->status);
        $this->receipt($invoice, '1300');
        $this->assertSame('partially_paid', $summary->fresh()->status);
        $this->assertNull($summary->fresh()->paid_on);
        $this->receipt($invoice, '1000', ['paid_on' => '2026-10-02']);
        $this->receipt($invoice, '2500', ['paid_on' => '2026-10-03']);
        $this->assertSame('paid', $invoice->fresh()->paymentStatus());
        $this->assertSame(0, $invoice->fresh()->remainingCents());
        $this->assertSame('paid', $summary->fresh()->status);
        $this->assertSame('2026-10-03', $summary->fresh()->paid_on->format('Y-m-d'));
        $this->assertSame($snapshot, $summary->fresh()->snapshot);
        $this->assertSame(15000, $summary->fresh()->total_cents);
        $this->get('/billing?tenant_id='.$this->tenant->id.'&month=2026-09')->assertOk()->assertSee('Fattura e incassi');
        $this->put('/billing/'.$summary->id.'/invoice', ['status' => 'invoiced', 'invoice_number' => 'CHANGED', 'invoice_date' => '2026-09-01'])->assertSessionHasErrors('status');
    }

    public function test_overpayments_negative_zero_and_future_dates_are_rejected(): void
    {
        $invoice = $this->invoice();
        $this->receipt($invoice, '1300');
        foreach (['3500.01', '-1', '0', '1.001'] as $amount) {
            $this->post('/invoices/'.$invoice->id.'/payments', ['amount' => $amount, 'paid_on' => '2026-10-02', 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('amount');
        }
        $this->post('/invoices/'.$invoice->id.'/payments', ['amount' => '1', 'paid_on' => '2099-01-01', 'request_key' => (string) Str::uuid()])->assertSessionHasErrors('paid_on');
        $this->assertSame(1, $invoice->payments()->count());
    }

    public function test_payment_retry_is_idempotent_and_duplicates_require_explicit_confirmation(): void
    {
        $invoice = $this->invoice();
        $data = $this->receipt($invoice, '100');
        $this->post('/invoices/'.$invoice->id.'/payments', $data)->assertSessionHasNoErrors();
        $this->assertSame(1, $invoice->payments()->count());
        $this->post('/invoices/'.$invoice->id.'/payments', array_replace($data, ['amount' => '101']))->assertSessionHasErrors('request_key');
        $duplicate = array_replace($data, ['request_key' => (string) Str::uuid()]);
        $this->post('/invoices/'.$invoice->id.'/payments', $duplicate)->assertSessionHasErrors('amount');
        $this->post('/invoices/'.$invoice->id.'/payments', $duplicate + ['allow_duplicate' => 1, 'duplicate_reason' => 'Due operazioni bancarie verificate'])->assertSessionHasNoErrors();
        $this->assertSame(20000, $invoice->fresh()->collectedCents());
    }

    public function test_duplicate_reference_is_rejected_even_with_different_amount(): void
    {
        $invoice = $this->invoice();
        $this->receipt($invoice, '100', ['reference' => 'CRO-TEST']);
        $this->post('/invoices/'.$invoice->id.'/payments', ['amount' => '101', 'paid_on' => '2026-10-02', 'reference' => 'CRO-TEST', 'request_key' => (string) Str::uuid(), 'allow_duplicate' => 1, 'duplicate_reason' => 'Non basta'])->assertSessionHasErrors('reference');
    }

    public function test_correction_and_void_are_audited_and_revision_protected(): void
    {
        $this->activate('2026-09');
        $summary = app(Billing::class)->finalize($this->tenant->id, '2026-09');
        $invoice = $this->invoice(['summary_id' => $summary->id]);
        $this->receipt($invoice, '4800');
        $payment = $invoice->payments()->firstOrFail();
        $url = '/invoices/'.$invoice->id.'/payments/'.$payment->id;
        $data = ['amount' => '1300', 'paid_on' => '2026-10-01', 'version' => 1, 'correction_reason' => 'Importo verificato su estratto conto'];
        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->assertSame('partially_paid', $summary->fresh()->status);
        $this->assertNull($summary->fresh()->paid_on);
        $this->assertSame(350000, $invoice->fresh()->remainingCents());
        $this->put($url, $data)->assertSessionHasErrors('version');
        $log = AuditLog::where('subject_type', 'InvoicePayment')->where('event', 'updated')->latest('id')->firstOrFail();
        $this->assertSame(480000, $log->before['amount_cents']);
        $this->assertSame(130000, $log->after['amount_cents']);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->put($url, ['void' => 1, 'version' => 2, 'correction_reason' => 'Operazione annullata dopo verifica'])->assertSessionHasNoErrors();
        $this->assertNotNull($payment->fresh()->voided_at);
        $this->assertSame(480000, $invoice->fresh()->remainingCents());
        $this->assertSame('invoiced', $summary->fresh()->status);
        $this->put($url, ['void' => 1, 'version' => 3, 'correction_reason' => 'Retry'])->assertSessionHasErrors('payment');
        $this->get('/invoices/'.$invoice->id)->assertOk()->assertSee('Operazione annullata dopo verifica')->assertSee('480000');
    }

    public function test_invoice_edit_is_traced_and_cannot_reduce_total_below_collections(): void
    {
        $invoice = $this->invoice();
        $this->receipt($invoice, '1300');
        $data = ['number' => 'TEST-2026/1', 'issued_on' => '2026-09-01', 'total' => '1200', 'version' => 1, 'correction_reason' => 'Verifica totale'];
        $this->put('/invoices/'.$invoice->id, $data)->assertSessionHasErrors('total');
        $data['total'] = '5000';
        $this->put('/invoices/'.$invoice->id, $data)->assertSessionHasNoErrors();
        $this->assertSame(370000, $invoice->fresh()->remainingCents());
        $this->put('/invoices/'.$invoice->id, $data)->assertSessionHasErrors('version');
        $this->get('/invoices/'.$invoice->id.'/edit')->assertOk();
    }

    public function test_overdue_and_payment_filters_and_period_totals(): void
    {
        $invoice = $this->invoice(['due_on' => '2026-09-30']);
        $this->receipt($invoice, '1300');
        $this->assertTrue($invoice->overdue());
        $this->get('/invoices?status=overdue')->assertOk()->assertSee('Scaduta')->assertViewHas('invoices', fn ($rows) => $rows->count() === 1);
        $this->get('/invoices?status=partial')->assertOk()->assertViewHas('invoices', fn ($rows) => $rows->count() === 1);
        $this->get('/invoices?status=paid')->assertOk()->assertViewHas('invoices', fn ($rows) => $rows->isEmpty());
        $this->get('/invoices?to=2026-09-01')->assertOk()->assertViewHas('invoices', fn ($rows) => $rows->count() === 1);
        $this->get('/invoices?from=2026-10-01&to=2026-10-20')->assertOk()->assertViewHas('totals', fn ($t) => (int) $t->billed === 0);
        $this->get('/invoices?tenant_id='.$this->other->id)->assertOk()->assertViewHas('invoices', fn ($rows) => $rows->isEmpty());
        $this->receipt($invoice, '3500', ['paid_on' => '2026-10-02']);
        $this->assertFalse($invoice->fresh()->overdue());
    }

    public function test_invoices_can_be_standalone_and_numbers_are_unique_per_tenant_and_year(): void
    {
        $invoice = $this->invoice();
        $this->assertNull($invoice->summary_id);
        $this->post('/invoices', ['tenant_id' => $this->tenant->id, 'number' => ' test-2026/1 ', 'issued_on' => '2026-09-01', 'total' => '4800'])->assertSessionHasErrors('number');
        $this->invoice(['tenant_id' => $this->other->id]);
        $this->assertDatabaseCount('invoices', 2);
        $this->get('/invoices/create')->assertOk()->assertSee('Aruba');
    }

    public function test_optional_summary_link_is_unique_and_cannot_cross_tenants(): void
    {
        $this->activate('2026-09');
        $summary = app(Billing::class)->finalize($this->tenant->id, '2026-09');
        $this->post('/invoices', ['tenant_id' => $this->other->id, 'summary_id' => $summary->id, 'number' => 'TEST', 'issued_on' => '2026-09-01', 'total' => '4800'])->assertNotFound();
        $invoice = $this->invoice(['summary_id' => $summary->id]);
        $this->get('/invoices/create?summary_id='.$summary->id)->assertRedirect('/invoices/'.$invoice->id);
        $this->post('/invoices', ['tenant_id' => $this->tenant->id, 'summary_id' => $summary->id, 'number' => 'OTHER', 'issued_on' => '2026-09-01', 'total' => '4800'])->assertSessionHasErrors('summary_id');
    }

    public function test_clients_cannot_access_administrative_invoice_or_payment_endpoints(): void
    {
        $invoice = $this->invoice();
        $this->receipt($invoice, '1300');
        $payment = $invoice->payments()->firstOrFail();
        foreach ([$this->client, $this->otherClient] as $user) {
            $this->actingAs($user)->get('/invoices')->assertForbidden();
            $this->get('/invoices/create')->assertForbidden();
            $this->get('/invoices/'.$invoice->id)->assertStatus($user->id === $this->client->id ? 403 : 404);
            $this->post('/invoices', [])->assertForbidden();
            $this->post('/invoices/'.$invoice->id.'/payments', [])->assertStatus($user->id === $this->client->id ? 403 : 404);
            $this->put('/invoices/'.$invoice->id.'/payments/'.$payment->id, [])->assertStatus($user->id === $this->client->id ? 403 : 404);
            $this->get('/dashboard')->assertOk()->assertDontSee('RISERVATO_FATTURA')->assertDontSee('Fatture e incassi');
        }
        $this->assertArrayNotHasKey('admin_notes', $invoice->toArray());
    }

    public function test_payment_cannot_be_corrected_through_another_invoice(): void
    {
        $first = $this->invoice();
        $this->receipt($first, '100');
        $payment = $first->payments()->firstOrFail();
        $other = $this->invoice(['tenant_id' => $this->other->id]);
        $this->put('/invoices/'.$other->id.'/payments/'.$payment->id, ['void' => 1, 'version' => 1, 'correction_reason' => 'Tentativo'])->assertNotFound();
    }

    public function test_legacy_references_are_not_imported_automatically_or_duplicated(): void
    {
        $this->activate('2026-09');
        $summary = app(Billing::class)->finalize($this->tenant->id, '2026-09');
        $summary->update(['status' => 'invoiced', 'invoice_number' => 'OLD-1', 'invoice_date' => '2026-09-01']);
        $migration = require database_path('migrations/2026_11_10_000400_invoices_and_payments.php');
        $migration->down();
        $migration->up();
        $this->assertDatabaseCount('invoices', 0);
        $this->assertSame('invoiced', $summary->fresh()->status);
        $this->post('/invoices', ['tenant_id' => $this->tenant->id, 'number' => 'OLD-1', 'issued_on' => '2026-09-01', 'total' => '4800'])->assertSessionHasErrors('summary_id');
        $this->invoice(['summary_id' => $summary->id, 'number' => 'OLD-1']);
        $this->assertDatabaseCount('invoice_payments', 0);
    }

    public function test_paid_legacy_summary_requires_explicit_confirmation_of_historical_receipt(): void
    {
        $this->activate('2026-09');
        $summary = app(Billing::class)->finalize($this->tenant->id, '2026-09');
        $summary->update(['status' => 'paid', 'invoice_number' => 'OLD-PAID', 'invoice_date' => '2026-09-01', 'paid_on' => '2026-10-01']);
        $data = ['tenant_id' => $this->tenant->id, 'summary_id' => $summary->id, 'number' => 'OLD-PAID', 'issued_on' => '2026-09-01', 'total' => '4800'];
        $this->post('/invoices', $data)->assertSessionHasErrors('confirm_legacy_payment');
        $this->assertDatabaseCount('invoices', 0);
        $this->post('/invoices', $data + ['confirm_legacy_payment' => 1])->assertSessionHasNoErrors();
        $invoice = Invoice::firstOrFail();
        $this->assertSame('paid', $invoice->paymentStatus());
        $this->assertSame(480000, $invoice->collectedCents());
        $this->assertSame('2026-10-01', $summary->fresh()->paid_on->format('Y-m-d'));
    }

    public function test_correction_cannot_overpay_and_early_deposits_keep_actual_date(): void
    {
        $invoice = $this->invoice();
        $this->receipt($invoice, '1300', ['paid_on' => '2026-08-20']);
        $payment = $invoice->payments()->firstOrFail();
        $this->receipt($invoice, '3000');
        $this->put('/invoices/'.$invoice->id.'/payments/'.$payment->id, ['amount' => '1800.01', 'paid_on' => '2026-08-20', 'version' => 1, 'correction_reason' => 'Verifica'])->assertSessionHasErrors('amount');
        $this->assertSame('2026-08-20', $payment->fresh()->paid_on->format('Y-m-d'));
        $this->assertSame(50000, $invoice->fresh()->remainingCents());
    }

    public function test_legacy_endpoint_cannot_duplicate_standalone_invoice_reference(): void
    {
        $invoice = $this->invoice();
        $this->activate('2026-09');
        $summary = app(Billing::class)->finalize($this->tenant->id, '2026-09');
        $this->put('/billing/'.$summary->id.'/invoice', ['status' => 'invoiced', 'invoice_number' => $invoice->number, 'invoice_date' => '2026-09-01'])->assertSessionHasErrors('invoice_number');
        $this->assertSame('to_invoice', $summary->fresh()->status);
    }

    public function test_invoices_block_empty_tenant_deletion_and_export_includes_receipts(): void
    {
        $invoice = $this->invoice(['tenant_id' => $this->other->id]);
        $this->receipt($invoice, '10');
        $this->other->update(['status' => 'archived']);
        $this->delete('/clients/'.$this->other->id, ['confirmation' => 'DELETE:beta', 'confirm' => 1])->assertSessionHasErrors('confirmation');
        $file = storage_path('app/invoice-export-test-'.Str::uuid().'.zip');
        try {
            $this->artisan('hub:tenant-data', ['tenant' => $this->other->id, '--export' => $file])->assertSuccessful();
            $zip = new \ZipArchive;
            $zip->open($file);
            $data = json_decode($zip->getFromName('data.json'), true, flags: JSON_THROW_ON_ERROR);
            $zip->close();
            $this->assertCount(1, $data['invoices']);
            $this->assertCount(1, $data['invoice_payments']);
        } finally {
            if (file_exists($file)) {
                unlink($file);
            }
        }
    }

    public function test_database_rejects_cross_tenant_payment_relation(): void
    {
        $invoice = $this->invoice();
        $this->expectException(QueryException::class);
        InvoicePayment::create(['tenant_id' => $this->other->id, 'invoice_id' => $invoice->id, 'amount_cents' => 100, 'paid_on' => '2026-10-01', 'request_key' => (string) Str::uuid()]);
    }
}
