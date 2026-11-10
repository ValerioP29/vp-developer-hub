<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantDeletion
{
    public static function assertConfirmed(Tenant $tenant, ?string $confirmation): void
    {
        if ($tenant->status !== 'archived' || $confirmation !== 'DELETE:'.$tenant->slug) {
            throw ValidationException::withMessages(['confirmation' => 'Archivia prima il cliente e inserisci la conferma esatta DELETE:'.$tenant->slug]);
        }
        if (DB::table('timers')->where('tenant_id', $tenant->id)->whereNotNull('started_at')->exists()) {
            throw ValidationException::withMessages(['confirmation' => 'Interrompere prima i timer attivi.']);
        }
    }

    public function deleteEmpty(Tenant $tenant, string $confirmation): void
    {
        DB::transaction(function () use ($tenant, $confirmation) {
            $tenant = Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            self::assertConfirmed($tenant, $confirmation);
            foreach (['invoice_payments', 'invoices', 'users', 'projects', 'applications', 'services', 'contracts', 'activations', 'interventions', 'time_entries', 'timers', 'tickets', 'ticket_comments', 'documents', 'summaries', 'adjustments', 'approvals'] as $table) {
                if (DB::table($table)->where('tenant_id', $tenant->id)->exists()) {
                    throw ValidationException::withMessages(['confirmation' => 'Il cliente contiene dati collegati: conservarlo archiviato. La cancellazione completa richiede la procedura CLI controllata.']);
                }
            }
            Audit::record('deleted', $tenant, $tenant->getAttributes());
            DB::table('audit_logs')->where('tenant_id', $tenant->id)->update(['tenant_id' => null]);
            $tenant->delete();
        });
    }
}
