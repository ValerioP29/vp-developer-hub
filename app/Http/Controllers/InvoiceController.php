<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Summary;
use App\Models\Tenant;
use App\Services\Invoicing;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    private function allowed(): void
    {
        abort_unless(auth()->user()->isAdmin() && auth()->user()->allowed('billing'), 403);
    }

    public function index(Request $request)
    {
        $this->allowed();
        $data = $request->validate(['tenant_id' => 'nullable|integer', 'status' => 'nullable|in:unpaid,partial,paid,overdue', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : '')]);
        $query = Invoice::query();
        if (! empty($data['tenant_id'])) {
            $query->where('tenant_id', Tenant::findOrFail($data['tenant_id'])->id);
        }
        foreach (['from' => '>=', 'to' => '<='] as $field => $operator) {
            if (! empty($data[$field])) {
                $query->whereDate('issued_on', $operator, $data[$field]);
            }
        }
        $sum = '(SELECT COALESCE(SUM(amount_cents),0) FROM invoice_payments WHERE invoice_payments.invoice_id = invoices.id AND invoice_payments.tenant_id = invoices.tenant_id AND voided_at IS NULL)';
        match ($data['status'] ?? null) {
            'paid' => $query->whereRaw("$sum = total_cents"),
            'partial' => $query->whereRaw("$sum > 0 AND $sum < total_cents"),
            'unpaid' => $query->whereRaw("$sum = 0"),
            'overdue' => $query->whereRaw("$sum < total_cents")->whereDate('due_on', '<', now(config('hub.timezone'))->toDateString()),
            default => null,
        };
        $totals = (clone $query)->selectRaw("COALESCE(SUM(total_cents),0) AS billed, COALESCE(SUM($sum),0) AS collected")->first();
        $invoices = $query->with('tenant')->withSum(['payments' => fn ($q) => $q->whereNull('voided_at')], 'amount_cents')->orderByDesc('issued_on')->orderByDesc('id')->paginate(20)->withQueryString();
        $tenants = Tenant::orderBy('name')->get();

        return view('hub.invoices.index', compact('invoices', 'totals', 'tenants'));
    }

    public function create(Request $request)
    {
        $this->allowed();
        $request->validate(['summary_id' => 'nullable|integer']);
        $summary = $request->filled('summary_id') ? Summary::findOrFail($request->integer('summary_id')) : null;
        if ($summary?->invoice) {
            return redirect('/invoices/'.$summary->invoice->id);
        }
        $invoice = new Invoice(['tenant_id' => $summary?->tenant_id, 'summary_id' => $summary?->id, 'number' => $summary?->invoice_number,
            'issued_on' => $summary?->invoice_date ?? now(config('hub.timezone'))->toDateString(),
            'total_cents' => $summary ? ($summary->snapshot['amount_due_cents'] ?? $summary->total_cents) : null]);

        return $this->form($invoice, $summary);
    }

    public function edit(Invoice $invoice)
    {
        $this->allowed();

        return $this->form($invoice, $invoice->summary);
    }

    private function form(Invoice $invoice, ?Summary $summary)
    {
        $tenants = Tenant::orderBy('name')->get();
        $summaries = Summary::whereDoesntHave('invoice')->with('tenant')->orderByDesc('month')->get();

        return view('hub.invoices.form', compact('invoice', 'summary', 'summaries', 'tenants'));
    }

    public function store(Request $request, Invoicing $service)
    {
        $this->allowed();
        $invoice = $service->saveInvoice($this->invoiceData($request));

        return redirect('/invoices/'.$invoice->id)->with('notice', 'Fattura esterna registrata.');
    }

    public function update(Request $request, Invoice $invoice, Invoicing $service)
    {
        $this->allowed();
        $service->saveInvoice($this->invoiceData($request, true), $invoice);

        return redirect('/invoices/'.$invoice->id)->with('notice', 'Rettifica della fattura registrata.');
    }

    private function invoiceData(Request $request, bool $edit = false): array
    {
        if (is_string($request->input('number'))) {
            $request->merge(['number' => trim($request->input('number'))]);
        }

        return $request->validate([
            'tenant_id' => $edit ? 'prohibited' : 'required|integer', 'summary_id' => $edit ? 'prohibited' : 'nullable|integer',
            'number' => 'required|string|max:100', 'issued_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'due_on' => 'nullable|date_format:Y-m-d|after_or_equal:issued_on', 'total' => 'required|regex:/^\d+(\.\d{1,2})?$/|numeric|min:0.01|max:1000000',
            'description' => 'nullable|string|max:10000', 'admin_notes' => 'nullable|string|max:10000',
            'confirm_legacy_payment' => 'sometimes|accepted', 'version' => $edit ? 'required|integer|min:1' : 'prohibited',
            'correction_reason' => $edit ? 'required|string|max:2000' : 'prohibited',
        ]);
    }

    public function show(Invoice $invoice)
    {
        $this->allowed();
        $invoice->load(['tenant', 'summary', 'payments' => fn ($q) => $q->orderBy('paid_on')->orderBy('id')]);
        $history = AuditLog::where('tenant_id', $invoice->tenant_id)->where(function ($q) use ($invoice) {
            $q->where(fn ($q) => $q->where('subject_type', 'Invoice')->where('subject_id', $invoice->id))
                ->orWhere(fn ($q) => $q->where('subject_type', 'InvoicePayment')->whereIn('subject_id', $invoice->payments->modelKeys()));
        })->orderByDesc('id')->get();

        return view('hub.invoices.show', compact('invoice', 'history'));
    }

    public function payment(Request $request, Invoice $invoice, Invoicing $service)
    {
        $this->allowed();
        $service->payment($invoice, $this->paymentData($request));

        return redirect('/invoices/'.$invoice->id)->with('notice', 'Incasso registrato.');
    }

    public function correctPayment(Request $request, Invoice $invoice, InvoicePayment $payment, Invoicing $service)
    {
        $this->allowed();
        abort_unless($payment->invoice_id === $invoice->id && $payment->tenant_id === $invoice->tenant_id, 404);
        $service->payment($invoice, $this->paymentData($request, true), $payment);

        return redirect('/invoices/'.$invoice->id)->with('notice', 'Correzione incasso registrata nello storico.');
    }

    private function paymentData(Request $request, bool $edit = false): array
    {
        $void = $edit && $request->boolean('void');
        $data = $request->validate([
            'amount' => ($void ? 'nullable' : 'required').'|regex:/^\d+(\.\d{1,2})?$/|numeric|min:0.01|max:1000000',
            'paid_on' => ($void ? 'nullable' : 'required').'|date_format:Y-m-d|before_or_equal:today',
            'method' => 'nullable|string|max:100', 'reference' => 'nullable|string|max:180', 'notes' => 'nullable|string|max:10000',
            'request_key' => $edit ? 'prohibited' : 'required|uuid', 'version' => $edit ? 'required|integer|min:1' : 'prohibited',
            'void' => $edit ? 'nullable|boolean' : 'prohibited', 'correction_reason' => $edit ? 'required|string|max:2000' : 'prohibited',
            'allow_duplicate' => 'sometimes|accepted', 'duplicate_reason' => 'nullable|string|max:2000',
        ]);

        // Stable null fields make idempotency comparisons independent of omitted optional inputs.
        return $data + ['method' => null, 'reference' => null, 'notes' => null];
    }
}
