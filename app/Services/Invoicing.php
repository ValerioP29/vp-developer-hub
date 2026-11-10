<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Summary;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Invoicing
{
    public static function cents(string $value): int
    {
        if (! preg_match('/^\d+(\.\d{1,2})?$/', $value) || (float) $value <= 0 || (float) $value > 1000000) {
            throw ValidationException::withMessages(['amount' => 'Importo positivo richiesto, massimo 1.000.000 € e due decimali.']);
        }
        [$whole, $decimal] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($decimal, 2, '0');
    }

    public function saveInvoice(array $data, ?Invoice $invoice = null): Invoice
    {
        return DB::transaction(function () use ($data, $invoice) {
            $tenantId = $invoice?->tenant_id ?? (int) $data['tenant_id'];
            Tenant::whereKey($tenantId)->lockForUpdate()->firstOrFail();
            if ($invoice) {
                $invoice->refresh();
                $this->revision($invoice->version, $data['version']);
            }
            $summaryId = $invoice ? $invoice->summary_id : ($data['summary_id'] ?? null);
            $summary = $summaryId ? Summary::where('tenant_id', $tenantId)->findOrFail($summaryId) : null;
            $year = (int) substr($data['issued_on'], 0, 4);
            $key = Invoice::numberKey($data['number']);
            if (Invoice::where('tenant_id', $tenantId)->where('issue_year', $year)->where('number_key', $key)->when($invoice, fn ($q) => $q->where('id', '!=', $invoice->id))->exists()) {
                $this->error('number', 'Fattura già registrata per cliente, anno e numero.');
            }
            if ($summary && Invoice::where('summary_id', $summary->id)->when($invoice, fn ($q) => $q->where('id', '!=', $invoice->id))->exists()) {
                $this->error('summary_id', 'Il consuntivo è già collegato a una fattura.');
            }
            // Legacy references remain untouched until an administrator explicitly links them.
            $legacy = Summary::where('tenant_id', $tenantId)->whereNotNull('invoice_number')->whereYear('invoice_date', $year)->get();
            foreach ($legacy as $candidate) {
                if (Invoice::numberKey($candidate->invoice_number) === $key && $candidate->id !== $summary?->id) {
                    $this->error('summary_id', 'Riferimento già presente nei consuntivi: collega quello corretto o risolvi prima i duplicati storici.');
                }
            }
            if (! $invoice && $summary?->invoice_number && (Invoice::numberKey($summary->invoice_number) !== $key || $summary->invoice_date?->toDateString() !== $data['issued_on'])) {
                $this->error('summary_id', 'Numero e data devono coincidere con il riferimento storico del consuntivo.');
            }
            $total = self::cents($data['total']);
            if ($invoice && $total < $invoice->collectedCents()) {
                $this->error('total', 'Il totale non può essere inferiore agli incassi attivi.');
            }
            $legacyPaid = ! $invoice && $summary?->status === 'paid';
            if ($legacyPaid && (empty($data['confirm_legacy_payment']) || ! $summary->paid_on || $summary->paid_on->toDateString() > now(config('hub.timezone'))->toDateString())) {
                $this->error('confirm_legacy_payment', 'Conferma esplicitamente importo totale e data dell’incasso storico, dopo averli verificati.');
            }
            $values = collect($data)->only(['number', 'issued_on', 'due_on', 'description', 'admin_notes', 'correction_reason'])->all();
            $values += ['tenant_id' => $tenantId, 'summary_id' => $summary?->id, 'number_key' => $key, 'issue_year' => $year, 'total_cents' => $total, 'version' => $invoice ? $invoice->version + 1 : 1];
            if ($invoice) {
                $invoice->update($values);
            } else {
                $invoice = Invoice::create($values);
            }
            if ($legacyPaid) {
                InvoicePayment::create(['tenant_id' => $tenantId, 'invoice_id' => $invoice->id, 'amount_cents' => $total, 'paid_on' => $summary->paid_on->toDateString(), 'request_key' => (string) Str::uuid(), 'notes' => 'Incasso storico confermato esplicitamente dal consuntivo #'.$summary->id]);
            }
            $this->syncSummary($invoice);

            return $invoice;
        });
    }

    public function payment(Invoice $invoice, array $data, ?InvoicePayment $payment = null): InvoicePayment
    {
        return DB::transaction(function () use ($invoice, $data, $payment) {
            Tenant::whereKey($invoice->tenant_id)->lockForUpdate()->firstOrFail();
            $invoice->refresh();
            if ($payment) {
                $payment->refresh();
                abort_unless($payment->invoice_id === $invoice->id && $payment->tenant_id === $invoice->tenant_id, 404);
                $this->revision($payment->version, $data['version']);
                if ($payment->voided_at) {
                    $this->error('payment', 'L’incasso annullato non è modificabile. Registra un nuovo incasso verificato.');
                }
            }
            $void = $payment && ! empty($data['void']);
            $values = $void ? [] : collect($data)->only(['paid_on', 'method', 'reference', 'notes'])->all();
            if (! $void) {
                $values['amount_cents'] = self::cents($data['amount']);
                if (! $payment && $previous = $invoice->payments()->where('request_key', $data['request_key'])->first()) {
                    foreach ($values as $key => $value) {
                        $existing = $key === 'paid_on' ? $previous->paid_on->toDateString() : $previous->$key;
                        if ($existing !== $value) {
                            $this->error('request_key', 'Richiesta già usata con dati diversi: ricarica la pagina.');
                        }
                    }

                    return $previous;
                }
                $collected = $invoice->collectedCents() - ($payment?->amount_cents ?? 0);
                if ($collected + $values['amount_cents'] > $invoice->total_cents) {
                    $this->error('amount', 'L’incasso supera il residuo. Le eccedenze devono essere riconciliate separatamente.');
                }
                $others = $invoice->payments()->whereNull('voided_at')->when($payment, fn ($q) => $q->where('id', '!=', $payment->id));
                if (! empty($values['reference']) && (clone $others)->where('reference', $values['reference'])->exists()) {
                    $this->error('reference', 'Riferimento operazione già presente su questa fattura.');
                }
                $duplicate = (clone $others)->whereDate('paid_on', $values['paid_on'])->where('amount_cents', $values['amount_cents'])->exists();
                if ($duplicate && (empty($data['allow_duplicate']) || empty($data['duplicate_reason']))) {
                    $this->error('amount', 'Incasso dello stesso importo e data già presente. Verifica e conferma esplicitamente se è un’operazione distinta.');
                }
                $values['duplicate_reason'] = $duplicate ? $data['duplicate_reason'] : null;
            }
            if ($payment) {
                $payment->update($values + ['version' => $payment->version + 1, 'correction_reason' => $data['correction_reason'], 'voided_at' => $void ? now() : null]);
            } else {
                $payment = InvoicePayment::create($values + ['tenant_id' => $invoice->tenant_id, 'invoice_id' => $invoice->id, 'request_key' => $data['request_key']]);
            }
            $this->syncSummary($invoice);

            return $payment;
        });
    }

    private function syncSummary(Invoice $invoice): void
    {
        if ($summary = $invoice->summary) {
            $status = $invoice->paymentStatus();
            $summary->update(['invoice_number' => $invoice->number, 'invoice_date' => $invoice->issued_on->toDateString(),
                'status' => match ($status) {
                    'paid' => 'paid', 'partial' => 'partially_paid', default => 'invoiced'
                },
                'paid_on' => $status === 'paid' ? $invoice->payments()->whereNull('voided_at')->max('paid_on') : null]);
        }
    }

    private function revision(int $current, int $expected): void
    {
        if ($current !== $expected) {
            $this->error('version', 'Dati modificati da un’altra operazione: ricarica prima di correggere.');
        }
    }

    private function error(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
