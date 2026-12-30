<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function create(Request $request)
    {
        $client = (int) $request->query('cliente');
        // Propone il tipo usato l'ultima volta con quel cliente.
        $kind = $client ? Invoice::where('tenant_id', $client)->latest('id')->value('kind') : null;
        $invoice = new Invoice(['tenant_id' => $client ?: null, 'kind' => $kind ?? 'agency', 'issued_on' => hub_today()]);

        return view('hub.invoice-form', ['invoice' => $invoice, 'clients' => $this->clients()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request) + $request->validate([
            'repeat' => 'nullable|integer|min:1|max:24', 'paid' => 'nullable|boolean',
            'paid_on' => 'nullable|required_if_accepted:paid|date_format:Y-m-d|before_or_equal:'.hub_today()->toDateString(),
        ]);
        $values = $this->values($data);
        $repeat = (int) ($data['repeat'] ?? 1);
        DB::transaction(function () use ($data, $values, $repeat) {
            $this->assertNumberFree($values);
            $series = $repeat > 1 ? (string) Str::uuid() : null;
            for ($n = 0; $n < $repeat; $n++) {
                $invoice = new Invoice($values + ['series' => $series]);
                $invoice->issued_on = $invoice->issued_on->addMonthsNoOverflow($n);
                $invoice->due_on = $invoice->due_on?->addMonthsNoOverflow($n);
                $invoice->number = $n === 0 ? $invoice->number : null;
                $invoice->save();
                if ($n === 0 && ! empty($data['paid'])) {
                    $this->collect($invoice, $invoice->total_cents, $data['paid_on']);
                }
            }
        });

        return redirect('/clienti/'.$values['tenant_id'])->with('notice', $repeat > 1 ? "Create $repeat fatture, una al mese." : 'Fattura salvata.');
    }

    public function edit(Invoice $invoice)
    {
        return view('hub.invoice-form', ['invoice' => $invoice, 'clients' => $this->clients($invoice->tenant_id), 'following' => $this->following($invoice)->count()]);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $data = $this->validated($request, $invoice);
        $values = $this->values($data);
        DB::transaction(function () use ($request, $invoice, $values) {
            $invoice = $this->locked($invoice);
            if ($values['total_cents'] < $invoice->collectedCents()) {
                throw ValidationException::withMessages(['total' => 'L’importo non può essere più basso di quanto già incassato.']);
            }
            $this->assertNumberFree($values, $invoice->id);
            $following = $request->boolean('following') ? $this->following($invoice)->get() : collect();
            $invoice->update($values);
            foreach ($following as $next) {
                $next->update(collect($values)->only(['kind', 'total_cents', 'description'])->all());
            }
        });

        return redirect('/clienti/'.$invoice->tenant_id)->with('notice', 'Fattura aggiornata.');
    }

    public function destroy(Request $request, Invoice $invoice)
    {
        DB::transaction(function () use ($request, $invoice) {
            $invoice = $this->locked($invoice);
            if ($invoice->collectedCents() > 0) {
                throw ValidationException::withMessages(['invoice' => 'Questa fattura ha un incasso: annulla prima l’incasso, poi eliminala.']);
            }
            $ids = $request->boolean('following') ? $this->following($invoice)->pluck('id') : collect();
            $ids->push($invoice->id);
            DB::table('invoice_payments')->whereIn('invoice_id', $ids)->delete();
            Invoice::whereIn('id', $ids)->delete();
        });

        return redirect('/clienti/'.$invoice->tenant_id)->with('notice', 'Fattura eliminata.');
    }

    public function pay(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['amount' => 'required|string|max:20', 'paid_on' => 'required|date_format:Y-m-d|before_or_equal:'.hub_today()->toDateString()]);
        $cents = hub_cents($data['amount'], 'amount');
        DB::transaction(function () use ($invoice, $cents, $data) {
            $invoice = $this->locked($invoice);
            if ($cents > $invoice->remainingCents()) {
                throw ValidationException::withMessages(['amount' => 'Restano da incassare '.hub_money(max(0, $invoice->remainingCents())).': l’importo è troppo alto o la fattura è già saldata.']);
            }
            $this->collect($invoice, $cents, $data['paid_on']);
        });

        return back()->with('notice', 'Incasso di '.hub_money($cents).' registrato.');
    }

    /** Annulla gli incassi della fattura, che torna da incassare. */
    public function unpay(Invoice $invoice)
    {
        DB::transaction(function () use ($invoice) {
            $this->locked($invoice);
            Payment::where('invoice_id', $invoice->id)->whereNull('voided_at')->update(['voided_at' => now(), 'correction_reason' => 'Annullato dal gestionale']);
        });

        return back()->with('notice', 'Incasso annullato: la fattura è di nuovo da incassare.');
    }

    private function collect(Invoice $invoice, int $cents, string $date): void
    {
        Payment::create(['tenant_id' => $invoice->tenant_id, 'invoice_id' => $invoice->id, 'amount_cents' => $cents, 'paid_on' => $date, 'request_key' => (string) Str::uuid()]);
    }

    private function locked(Invoice $invoice): Invoice
    {
        return Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
    }

    /** Le successive della stessa serie mensile, senza incassi. */
    private function following(Invoice $invoice)
    {
        return Invoice::whereNotNull('series')->where('series', $invoice->series)->where('issued_on', '>', $invoice->issued_on->toDateString())->whereDoesntHave('payments');
    }

    private function clients(?int $include = null)
    {
        return Client::where('status', 'active')->when($include, fn ($q) => $q->orWhere('id', $include))->orderBy('name')->get();
    }

    private function assertNumberFree(array $values, ?int $ignore = null): void
    {
        $number = mb_strtolower(trim((string) ($values['number'] ?? '')));
        if ($number !== '' && Invoice::where(['tenant_id' => $values['tenant_id'], 'issue_year' => (int) substr($values['issued_on'], 0, 4), 'number_key' => $number])
            ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            throw ValidationException::withMessages(['number' => 'Questo numero di fattura è già registrato per il cliente nello stesso anno.']);
        }
    }

    private function values(array $data): array
    {
        return collect($data)->only(['tenant_id', 'kind', 'number', 'issued_on', 'due_on', 'description', 'admin_notes'])->all()
            + ['total_cents' => hub_cents($data['total'], 'total')];
    }

    private function validated(Request $request, ?Invoice $invoice = null): array
    {
        // Il cliente di una fattura esistente non cambia: gli incassi sono legati a lui.
        $data = $request->validate([
            'tenant_id' => $invoice ? 'nullable' : 'required|integer|exists:tenants,id',
            'kind' => 'required|in:'.implode(',', array_keys(Invoice::KINDS)), 'description' => 'nullable|string|max:2000',
            'number' => 'nullable|string|max:100', 'total' => 'required|string|max:20',
            'issued_on' => 'required|date_format:Y-m-d|after:1999-12-31|before:2100-01-01',
            'due_on' => 'nullable|date_format:Y-m-d|after_or_equal:issued_on|before:2100-01-01', 'admin_notes' => 'nullable|string|max:5000',
        ]);

        return $invoice ? ['tenant_id' => $invoice->tenant_id] + $data : $data;
    }
}
