<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Elimina definitivamente i resti del vecchio portale. Restano clienti, fatture, incassi,
 * lavori svolti, obiettivi, percentuale tasse e l'accesso del titolare.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $t) {
            $t->dropForeign(['summary_id', 'tenant_id']);
            $t->dropUnique(['summary_id']);
        });
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn('summary_id'));

        // Dalle tabelle collegate a quelle principali: senza CASCADE, un legame imprevisto ferma tutto.
        foreach (['audit_logs', 'documents', 'adjustments', 'approvals', 'timers', 'time_entries', 'interventions', 'ticket_comments',
            'tickets', 'activations', 'summaries', 'contracts', 'services', 'applications', 'projects', 'packages', 'categories'] as $table) {
            Schema::drop($table);
        }

        $clients = DB::table('users')->where('role', '!=', 'super_admin');
        DB::table('sessions')->whereIn('user_id', (clone $clients)->pluck('id'))->delete();
        DB::table('password_reset_tokens')->whereIn('email', (clone $clients)->pluck('email'))->delete();
        $clients->delete();
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS valid_user_tenant');
        }
        // SQLite ricostruisce la tabella e non sa ricopiare un indice su LOWER(username).
        DB::statement('DROP INDEX users_username_unique');
        Schema::table('users', fn (Blueprint $t) => $t->dropForeign(['tenant_id']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['tenant_id', 'permissions', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']));
        DB::statement('CREATE UNIQUE INDEX users_username_unique ON users (LOWER(username))');
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn('email_notifications'));

        // Documenti caricati nel vecchio portale. Un problema sui file non deve bloccare l'avvio.
        try {
            Storage::disk('local')->deleteDirectory('tenants');
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Pulizia definitiva: per tornare indietro serve il backup del database.');
    }
};
