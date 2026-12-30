<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\Figures;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ClientController extends Controller
{
    public function index()
    {
        $figures = new Figures;
        $year = $figures->today->year;
        $clients = Client::orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")->orderBy('name')->get();

        return view('hub.clients', compact('figures', 'year', 'clients'));
    }

    public function create()
    {
        return view('hub.client-form', ['client' => new Client]);
    }

    public function store(Request $request)
    {
        $client = Client::create($this->validated($request));

        return redirect('/clienti/'.$client->id)->with('notice', 'Cliente creato. Ora puoi inserire le sue fatture.');
    }

    public function show(Request $request, Client $client)
    {
        $figures = new Figures($client->id);
        $year = $this->year($request, $figures);
        $logs = $this->logs($client, $year)->get();

        return view('hub.client', [
            'client' => $client, 'figures' => $figures, 'year' => $year, 'totals' => $figures->totals($year),
            'invoices' => $figures->invoicesOf($year)->groupBy('kind'), 'logs' => $logs,
        ]);
    }

    public function edit(Client $client)
    {
        return view('hub.client-form', compact('client'));
    }

    public function update(Request $request, Client $client)
    {
        $client->update($this->validated($request));

        return redirect('/clienti/'.$client->id)->with('notice', 'Cliente aggiornato.');
    }

    public function export(Request $request, Client $client, string $format)
    {
        $figures = new Figures($client->id);
        $year = $this->year($request, $figures);
        $invoices = $figures->invoicesOf($year)->reverse()->values();
        $logs = $this->logs($client, $year)->get()->reverse()->values();
        $totals = $figures->totals($year);
        $name = 'Riepilogo-'.Str::slug($client->name).'-'.($year ?? 'completo');
        if ($format === 'pdf') {
            // Il PDF può essere girato al cliente: niente tasse, netto o note private.
            return Pdf::loadView('hub.report', compact('client', 'year', 'invoices', 'logs', 'totals'))->setPaper('a4')
                ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false])->download($name.'.pdf');
        }

        return response()->streamDownload(function () use ($client, $year, $invoices, $logs, $totals, $figures) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            $row = fn (array $values) => fputcsv($stream, array_map(fn ($v) => preg_match('/^\s*[=+\-@\t\r]/u', (string) $v) ? "'".$v : $v, $values), ';', '"', '');
            $row(['Cliente', $client->name]);
            $row(['Periodo', $year ?? 'Tutto']);
            $row(['Incassato', hub_amount($totals['collected'])]);
            $row(['Da parte per tasse ('.($figures->basisPoints / 100).'%)', hub_amount($totals['reserve'])]);
            $row(['Netto', hub_amount($totals['net'])]);
            $row(['Da incassare', hub_amount($totals['open'])]);
            $row([]);
            $row(['Tipo', 'Numero', 'Data fattura', 'Scadenza', 'Descrizione', 'Importo', 'Incassato', 'Ultimo incasso', 'Stato', 'Note']);
            foreach ($invoices as $i) {
                $row([$i->kindLabel(), $i->number, $i->issued_on->format('d/m/Y'), $i->due_on?->format('d/m/Y'), $i->description, hub_amount($i->total_cents),
                    hub_amount($i->collectedCents()), $i->payments->last()?->paid_on->format('d/m/Y'), $i->statusLabel(), $i->admin_notes]);
            }
            $row([]);
            $row(['Data', 'Cosa ho fatto', 'Ore']);
            foreach ($logs as $log) {
                $row([$log->done_on->format('d/m/Y'), $log->description, $log->minutes ? number_format($log->minutes / 60, 2, ',', '') : '']);
            }
            fclose($stream);
        }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function logs(Client $client, ?int $year)
    {
        return $client->workLogs()->when($year, fn ($q) => $q->whereBetween('done_on', [$year.'-01-01', $year.'-12-31']))
            ->orderByDesc('done_on')->orderByDesc('id');
    }

    /** null = tutti gli anni. */
    private function year(Request $request, Figures $figures): ?int
    {
        if ($request->query('anno') === 'tutti') {
            return null;
        }
        $year = (int) $request->query('anno');

        return $year >= 2000 && $year <= $figures->today->year ? $year : $figures->today->year;
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:180', 'contact_name' => 'nullable|string|max:255', 'email' => 'nullable|email|max:180',
            'phone' => 'nullable|string|max:255', 'vat_number' => 'nullable|string|max:255', 'tax_code' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255', 'status' => 'required|in:active,archived',
        ]);
    }
}
