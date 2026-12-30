<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Passaggio al gestionale semplice. Aggiunge soltanto: nessuna tabella e nessun dato
 * della versione precedente viene cancellato.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $t) {
            $t->string('kind', 20)->default('development')->index();
            $t->uuid('series')->nullable()->index();
            $t->string('number', 100)->nullable()->change();
            $t->string('number_key', 100)->nullable()->change();
        });
        Schema::create('work_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->date('done_on');
            $t->text('description');
            $t->unsignedInteger('minutes')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'done_on']);
        });
        Schema::create('goals', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year')->unique();
            $t->unsignedBigInteger('target_cents');
            $t->timestamps();
        });

        // Le fatture nate da un consuntivo mensile erano accordi continuativi.
        DB::table('invoices')->whereNotNull('summary_id')->update(['kind' => 'maintenance']);
        $this->importSummaries();
        $this->importInterventions();
    }

    /** Consuntivi già fatturati o pagati ma mai collegati a una fattura. */
    private function importSummaries(): void
    {
        $linked = DB::table('invoices')->whereNotNull('summary_id')->pluck('summary_id')->all();
        $rows = DB::table('summaries')->where('total_cents', '>', 0)
            ->where(fn ($q) => $q->whereNotNull('invoice_number')->orWhereIn('status', ['invoiced', 'partially_paid', 'paid']))->orderBy('id')->get();
        foreach ($rows as $row) {
            $number = trim((string) $row->invoice_number) ?: null;
            $key = $number === null ? null : mb_strtolower($number);
            $issued = substr($row->invoice_date ?? $row->paid_on ?? $row->month, 0, 10);
            $year = (int) substr($issued, 0, 4);
            $exists = $key !== null && DB::table('invoices')->where(['tenant_id' => $row->tenant_id, 'issue_year' => $year, 'number_key' => $key])->exists();
            if ($exists || in_array($row->id, $linked, true)) {
                continue;
            }
            $id = DB::table('invoices')->insertGetId([
                'tenant_id' => $row->tenant_id, 'summary_id' => $row->id, 'kind' => 'maintenance',
                'number' => $number, 'number_key' => $key, 'issue_year' => $year,
                'issued_on' => $issued, 'total_cents' => $row->total_cents,
                'description' => 'Consuntivo '.substr($row->month, 5, 2).'/'.substr($row->month, 0, 4),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($row->status === 'paid' && $row->paid_on) {
                DB::table('invoice_payments')->insert([
                    'tenant_id' => $row->tenant_id, 'invoice_id' => $id, 'amount_cents' => $row->total_cents,
                    'paid_on' => substr($row->paid_on, 0, 10), 'request_key' => (string) Str::uuid(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    /** Gli interventi svolti diventano righe di "Cosa ho fatto". */
    private function importInterventions(): void
    {
        $seconds = DB::table('time_entries')->selectRaw('intervention_id, SUM(seconds) AS total')->groupBy('intervention_id')->pluck('total', 'intervention_id');
        DB::table('interventions')->orderBy('id')->chunkById(500, function ($rows) use ($seconds) {
            foreach ($rows as $row) {
                $worked = (int) ($seconds[$row->id] ?? 0);
                if ($row->status !== 'completed' && $worked === 0) {
                    continue;
                }
                DB::table('work_logs')->insert([
                    'tenant_id' => $row->tenant_id, 'done_on' => substr($row->performed_on, 0, 10),
                    'description' => $row->title.($row->description ? "\n".$row->description : ''),
                    'minutes' => $worked ? max(1, (int) round($worked / 60)) : null,
                    'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Le fatture senza numero non esistevano nello schema precedente: number resta facoltativo.
        Schema::dropIfExists('goals');
        Schema::dropIfExists('work_logs');
        Schema::table('invoices', fn (Blueprint $t) => $t->dropIndex(['kind']));
        Schema::table('invoices', fn (Blueprint $t) => $t->dropIndex(['series']));
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn(['kind', 'series']));
    }
};
