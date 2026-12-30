<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Goal;
use App\Models\HubSetting;
use App\Services\Figures;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function dashboard(Request $request)
    {
        $figures = new Figures;
        $year = $this->year($request, $figures);
        $clients = Client::orderBy('name')->get()
            ->map(fn (Client $c) => ['client' => $c, 'totals' => $figures->totals($year, $c->id)])
            ->filter(fn ($row) => $row['client']->isActive() || $row['totals']['collected'] || $row['totals']['open'])
            ->sortByDesc(fn ($row) => $row['totals']['collected'])->values();

        return view('hub.dashboard', ['figures' => $figures, 'year' => $year, 'totals' => $figures->totals($year), 'clients' => $clients]);
    }

    public function stats(Request $request)
    {
        $figures = new Figures;
        $year = $this->year($request, $figures);
        $current = $figures->today->year;
        // Da ottobre si ragiona già sull'anno prossimo.
        $goalYear = (int) $request->query('obiettivo', $figures->today->month >= 10 ? $current + 1 : $current);
        $goalYear = in_array($goalYear, [$current, $current + 1], true) ? $goalYear : $current;
        $target = Goal::where('year', $goalYear)->value('target_cents');
        $forecast = $figures->forecast($goalYear);

        return view('hub.stats', [
            'figures' => $figures, 'year' => $year, 'current' => $current, 'totals' => $figures->totals($year),
            'previous' => $figures->totals($year - 1), 'yearForecast' => $figures->forecast($year),
            'months' => $figures->monthly($year), 'kinds' => $figures->byKind($year), 'byClient' => $figures->byClient($year),
            'clients' => Client::pluck('name', 'id'), 'goalYear' => $goalYear, 'target' => $target, 'forecast' => $forecast,
            'plan' => $target ? $figures->plan($goalYear, $target, $forecast) : null,
            'base' => $figures->forecast($goalYear - 1)['total'],
        ]);
    }

    public function goal(Request $request)
    {
        $current = hub_today()->year;
        $data = $request->validate(['year' => 'required|integer|in:'.$current.','.($current + 1), 'target' => 'required|string|max:20']);
        Goal::updateOrCreate(['year' => $data['year']], ['target_cents' => hub_cents($data['target'], 'target')]);

        return redirect('/statistiche?obiettivo='.$data['year'].'#obiettivo')->with('notice', 'Obiettivo '.$data['year'].' salvato.');
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['percent' => 'required|integer|min:0|max:100']);
        HubSetting::findOrFail(1)->update(['reserve_basis_points' => $data['percent'] * 100]);

        return back()->with('notice', 'Percentuale tasse aggiornata al '.$data['percent'].'%.');
    }

    private function year(Request $request, Figures $figures): int
    {
        $year = (int) $request->query('anno');

        return in_array($year, $figures->years(), true) ? $year : $figures->today->year;
    }
}
