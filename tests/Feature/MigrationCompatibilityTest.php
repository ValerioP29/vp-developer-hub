<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Project;
use App\Services\Billing;
use Illuminate\Support\Facades\DB;

class MigrationCompatibilityTest extends HubTestCase
{
    public function test_all_five_migrations_preserve_existing_business_rows_and_approved_conditions(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Data-bearing ALTER TABLE checks require PostgreSQL; SQLite rebuilds referenced tables.');
        }
        $activation = $this->activate('2026-09');
        $summary = app(Billing::class)->finalize($this->tenant->id, '2026-09');
        $summary->update(['status' => 'paid', 'invoice_number' => 'LEGACY', 'invoice_date' => '2026-10-01', 'paid_on' => '2026-10-02']);
        foreach (['active', 'suspended', 'archived', 'completed'] as $status) {
            Project::create(['tenant_id' => $this->tenant->id, 'name' => 'Existing '.$status, 'status' => $status, 'description' => 'Preserve']);
        }
        $project = Project::firstOrFail();
        $application = Application::create(['tenant_id' => $this->tenant->id, 'project_id' => $project->id, 'name' => 'Existing application', 'status' => 'active']);
        $paths = glob(database_path('migrations/2026_11_10_*.php'));
        $this->assertCount(5, $paths);
        $migrations = array_map(fn ($path) => require $path, $paths);
        foreach (array_reverse($migrations) as $migration) {
            $migration->down();
        }
        $before = [];
        foreach (['tenants', 'projects', 'applications', 'contracts', 'activations', 'summaries'] as $table) {
            $before[$table] = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        }
        foreach ($migrations as $migration) {
            $migration->up();
        }
        foreach ($before as $table => $rows) {
            foreach ($rows as $row) {
                $actual = (array) DB::table($table)->find($row['id']);
                foreach ($row as $key => $value) {
                    $expected = $table === 'projects' && $key === 'status' && $value === 'active' ? 'in_progress' : $value;
                    $this->assertSame($expected, $actual[$key], $table.'.'.$key);
                }
            }
        }
        $this->assertNull($activation->fresh()->weekly_minutes);
        $this->assertNull($application->fresh()->production_url);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('invoice_payments', 0);
        $this->assertDatabaseHas('hub_settings', ['id' => 1, 'reserve_basis_points' => 3000]);
        $migrations[0]->down();
        $this->assertSame('in_progress', $project->fresh()->status); // Semantic downgrade is deliberately not automatic.
        $migrations[0]->up();
    }
}
