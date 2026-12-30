<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\WorkLog;
use Illuminate\Http\Request;

class WorkLogController extends Controller
{
    public function store(Request $request, Client $client)
    {
        $client->workLogs()->create($this->validated($request));

        return redirect('/clienti/'.$client->id.'#lavori')->with('notice', 'Lavoro registrato.');
    }

    public function edit(WorkLog $log)
    {
        return view('hub.work-form', compact('log'));
    }

    public function update(Request $request, WorkLog $log)
    {
        $log->update($this->validated($request));

        return redirect('/clienti/'.$log->tenant_id.'#lavori')->with('notice', 'Lavoro aggiornato.');
    }

    public function destroy(WorkLog $log)
    {
        $log->delete();

        return redirect('/clienti/'.$log->tenant_id.'#lavori')->with('notice', 'Lavoro eliminato.');
    }

    private function validated(Request $request): array
    {
        $request->merge(['hours' => str_replace(',', '.', (string) $request->input('hours')) ?: null]);
        $data = $request->validate([
            'done_on' => 'required|date_format:Y-m-d|after:1999-12-31|before:2100-01-01',
            'description' => 'required|string|max:5000', 'hours' => 'nullable|numeric|min:0|max:1000',
        ]);

        return ['done_on' => $data['done_on'], 'description' => $data['description'],
            'minutes' => empty($data['hours']) ? null : (int) round($data['hours'] * 60)];
    }
}
