<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Contract;
use App\Services\Billing;
use App\Services\ContractSchedule;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class WeeklyContractTest extends HubTestCase
{
    private function weekly(): void
    {
        $this->contract->update(['model' => 'fixed', 'fee_cents' => 70000, 'weekly_minutes' => 960,
            'work_schedule' => [1 => 240, 2 => 240, 3 => 240, 4 => 240],
            'extra_packages' => [['name' => '10 ore', 'minutes' => 600, 'price_cents' => 13000], ['name' => '20 ore', 'minutes' => 1200, 'price_cents' => 23400], ['name' => '30 ore', 'minutes' => 1800, 'price_cents' => 31500]]]);
    }

    public function test_real_calendar_and_fixed_fee_across_months(): void
    {
        $this->weekly();
        foreach (['2026-11' => 4080, '2026-12' => 4560, '2027-02' => 3840] as $month => $minutes) {
            $activation = $this->activate($month, ['fee_cents' => 70000]);
            $this->assertSame($minutes, $activation->included_minutes);
            $p = $this->preview($month);
            $this->assertSame($minutes * 60, $p['expected_seconds']);
            $this->assertSame(70000, $p['total_cents']);
            $this->assertSame(960, $p['weekly_minutes']);
        }
    }

    public function test_november_case_distinguishes_included_work_residue_and_authorized_extra(): void
    {
        Carbon::setTestNow('2026-11-10 12:00:00');
        CarbonImmutable::setTestNow('2026-11-10 12:00:00');
        $this->weekly();
        $activation = $this->activate('2026-11', ['fee_cents' => 70000, 'hourly_rate_cents' => 0]);
        $this->entry(240, '2026-11-02T09:00');
        $p = $this->preview('2026-11');
        $this->assertSame(68 * 3600, $p['expected_seconds']);
        $this->assertSame(4 * 3600, $p['used_seconds']);
        $this->assertSame(64 * 3600, $p['remaining_seconds']);
        $this->assertSame(70000, $p['total_cents']);
        $outside = $this->work->replicate();
        $outside->uses_package = false;
        $outside->save();
        $this->entry(120, '2026-11-03T09:00', $outside);
        $this->assertSame(7200, $this->preview('2026-11')['pending_seconds']);
        $this->assertSame(70000, $this->preview('2026-11')['total_cents']);
        $this->post('/approvals', ['tenant_id' => $this->tenant->id, 'month' => '2026-11', 'title' => 'Extra di verifica', 'description' => 'Fixture fittizia, due ore fuori accordo', 'minutes' => 600, 'amount' => '130', 'extra_choice' => $activation->id.':0'])->assertSessionHasNoErrors();
        $approval = Approval::latest('id')->firstOrFail();
        $this->actingAs($this->client)->post('/approvals/'.$approval->id.'/decide', ['status' => 'approved', 'confirm' => 1])->assertSessionHasNoErrors();
        $p = $this->preview('2026-11');
        $this->assertSame(70000, $p['base_cents']);
        $this->assertSame(2600, $p['extra_cents']);
        $this->assertSame(72600, $p['total_cents']);
        $this->assertSame(64 * 3600, $p['remaining_seconds']);
    }

    public function test_contract_changes_only_affect_future_activations(): void
    {
        $this->weekly();
        $old = $this->activate('2026-11', ['fee_cents' => 70000]);
        $this->contract->update(['weekly_minutes' => 480, 'work_schedule' => [5 => 480], 'extra_packages' => [], 'fee_cents' => 80000]);
        $new = $this->activate('2026-12', ['fee_cents' => 80000]);
        $this->assertSame(4080, $old->fresh()->included_minutes);
        $this->assertSame(960, $old->fresh()->weekly_minutes);
        $this->assertSame(13000, $old->fresh()->extra_packages[0]['price_cents']);
        $this->assertSame(70000, $old->fresh()->fee_cents);
        $this->assertSame(1920, $new->included_minutes);
        $this->assertSame(80000, $new->fee_cents);
    }

    public function test_legacy_approved_activation_is_not_recalculated(): void
    {
        $old = $this->activate('2026-11');
        $this->weekly();
        $this->assertNull($old->fresh()->weekly_minutes);
        $this->assertSame(18000, $this->preview('2026-11')['included_seconds']);
        $this->assertSame(15000, $this->preview('2026-11')['base_cents']);
        $this->expectException(ValidationException::class);
        $this->activate('2026-11', ['fee_cents' => 70000]);
    }

    public function test_invalid_schedule_and_changed_fee_are_rejected(): void
    {
        $this->weekly();
        $this->post('/manage/contracts', $this->contractData() + ['weekly_minutes' => 960, 'work_schedule' => [1 => 240]])->assertSessionHasErrors('weekly_minutes');
        $this->post('/manage/contracts', $this->contractData() + ['work_schedule' => [8 => 240]])->assertSessionHasErrors();
        $this->expectException(ValidationException::class);
        $this->activate('2026-11', ['fee_cents' => 69999]);
    }

    private function contractData(): array
    {
        return ['tenant_id' => $this->tenant->id, 'name' => 'Contratto', 'model' => 'fixed', 'starts_on' => '2026-01-01', 'fee_cents' => '700', 'hourly_rate_cents' => '0', 'included_minutes' => 0, 'status' => 'active'];
    }

    public function test_schedule_and_extra_packages_can_be_edited_through_form(): void
    {
        $data = $this->contractData() + ['weekly_minutes' => 960, 'work_schedule' => [1 => 240, 2 => 240, 3 => 240, 4 => 240], 'extra_packages' => [['name' => '10 ore', 'minutes' => 600, 'price' => '130.00'], ['name' => null, 'minutes' => null, 'price' => null]]];
        $this->put('/manage/contracts/'.$this->contract->id, $data)->assertSessionHasNoErrors();
        $this->assertSame(960, $this->contract->fresh()->weekly_minutes);
        $this->assertCount(1, $this->contract->fresh()->extra_packages);
        $this->get('/manage/contracts/'.$this->contract->id.'/edit')->assertOk()->assertSee('work_schedule[1]', false);
        $this->get('/manage/contracts/'.$this->contract->id)->assertOk()->assertSee('10 ore');
        $data['weekly_minutes'] = null;
        $data['work_schedule'] = [1 => 0];
        $data['extra_packages'] = [];
        $this->put('/manage/contracts/'.$this->contract->id, $data)->assertSessionHasNoErrors();
        $this->assertNull($this->contract->fresh()->weekly_minutes);
    }

    public function test_extra_package_euros_create_edit_and_read_back_exact_cents_without_repricing_history(): void
    {
        $data = $this->contractData() + ['extra_packages' => [['name' => 'Extra esatto', 'minutes' => 60, 'price' => '130.29']]];
        $this->post('/manage/contracts', $data)->assertSessionHasNoErrors();
        $created = Contract::latest('id')->firstOrFail();
        $this->assertSame(13029, $created->extra_packages[0]['price_cents']);
        $this->get('/manage/contracts/'.$created->id.'/edit')->assertOk()->assertSee('value="130.29"', false);
        $this->get('/manage/contracts/'.$created->id)->assertOk()->assertSee('130,29');
        $activation = $this->activate('2026-11');
        $before = $activation->fresh()->getRawOriginal();
        // Existing JSON stays in cents and is formatted in euros when opened in the new form.
        $this->contract->update(['extra_packages' => [['name' => 'Storico', 'minutes' => 60, 'price_cents' => 23401]]]);
        $this->get('/manage/contracts/'.$this->contract->id.'/edit')->assertOk()->assertSee('value="234.01"', false);
        foreach (['0.01' => 1, '234.01' => 23401, '1000000.00' => 100000000] as $euros => $cents) {
            $data['extra_packages'][0]['price'] = $euros;
            $this->put('/manage/contracts/'.$this->contract->id, $data)->assertSessionHasNoErrors();
            $this->assertSame($cents, $this->contract->fresh()->extra_packages[0]['price_cents']);
        }
        $this->assertSame($before, $activation->fresh()->getRawOriginal());
        foreach (['0', '-1', '1.001', '1e2', '130,29', '1000000.01', ['1']] as $invalid) {
            $data['extra_packages'][0]['price'] = $invalid;
            $this->put('/manage/contracts/'.$this->contract->id, $data)->assertSessionHasErrors('extra_packages.0.price');
        }
        $data['extra_packages'] = [['name' => 'Formato browser obsoleto', 'minutes' => 60, 'price_cents' => 13029]];
        $this->put('/manage/contracts/'.$this->contract->id, $data)->assertSessionHasErrors();
    }

    public function test_recordings_consume_calendar_and_only_approved_extras_are_charged(): void
    {
        $this->weekly();
        $a = $this->activate('2026-09', ['fee_cents' => 70000, 'hourly_rate_cents' => 0]);
        // September has 18 agreed days = 72 hours; record 76 hours without overlap.
        for ($day = 1; $day <= 19; $day++) {
            $this->entry(240, sprintf('2026-09-%02dT09:00', $day));
        }
        $p = $this->preview('2026-09');
        $this->assertSame(72 * 3600, $p['used_seconds']);
        $this->assertSame(4 * 3600, $p['pending_seconds']);
        $this->assertSame(70000, $p['total_cents']);
        $this->post('/approvals', ['tenant_id' => $this->tenant->id, 'month' => '2026-09', 'title' => 'Extra', 'description' => '10 ore a consumo', 'minutes' => 600, 'amount' => '26', 'extra_choice' => $a->id.':0'])->assertSessionHasNoErrors();
        $approval = Approval::latest('id')->firstOrFail();
        $this->assertSame(0, $this->preview('2026-09')['extra_cents']);
        $this->actingAs($this->client)->post('/approvals/'.$approval->id.'/decide', ['status' => 'approved', 'confirm' => 1])->assertSessionHasNoErrors();
        $p = $this->preview('2026-09');
        $this->assertSame(2600, $p['extra_cents']);
        $this->assertSame(7200, $p['approved_extra_seconds']);
        $this->assertSame(7200, $p['pending_seconds']);
        $this->assertSame(70000, $p['base_cents']);
    }

    public function test_package_time_cap_and_historical_price_survive_contract_edit(): void
    {
        $this->weekly();
        $a = $this->activate('2026-09', ['fee_cents' => 70000]);
        $this->work->update(['uses_package' => false]);
        $this->entry(180, '2026-09-01T09:00');
        $this->post('/approvals', ['tenant_id' => $this->tenant->id, 'month' => '2026-09', 'title' => 'Extra', 'description' => 'Limite 1 ora', 'minutes' => 60, 'amount' => '130', 'extra_choice' => $a->id.':0'])->assertSessionHasNoErrors();
        $approval = Approval::latest('id')->firstOrFail();
        $approval->update(['status' => 'approved']);
        $this->contract->update(['extra_packages' => []]);
        $p = $this->preview('2026-09');
        $this->assertSame(1300, $p['extra_cents']);
        $this->assertSame(3600, $p['approved_extra_seconds']);
        $this->assertSame(7200, $p['pending_seconds']);
    }

    public function test_extra_package_cannot_cross_tenant_month_or_caps(): void
    {
        $this->weekly();
        $a = $this->activate('2026-11', ['fee_cents' => 70000]);
        $data = ['tenant_id' => $this->tenant->id, 'month' => '2026-11', 'title' => 'Extra', 'description' => 'Test', 'minutes' => 600, 'amount' => '130', 'extra_choice' => $a->id.':0'];
        foreach ([['tenant_id' => $this->other->id], ['month' => '2026-12'], ['minutes' => 601], ['amount' => '131']] as $change) {
            $this->post('/approvals', array_replace($data, $change))->assertSessionHasErrors('extra_choice');
        }
        $this->actingAs($this->client)->post('/billing/activate', ['contract_id' => $this->contract->id])->assertForbidden();
        $this->put('/manage/contracts/'.$this->contract->id, $this->contractData())->assertForbidden();
        $this->actingAs($this->otherClient)->get('/manage/contracts/'.$this->contract->id)->assertNotFound();
    }

    public function test_weekly_details_are_available_in_billing_pdf_and_csv(): void
    {
        $this->weekly();
        $this->activate('2026-11', ['fee_cents' => 70000]);
        $this->get('/billing?tenant_id='.$this->tenant->id.'&month=2026-11')->assertOk()->assertSee('Calendario dell’attivazione')->assertSee('68,00');
        $csv = $this->get('/reports/'.$this->tenant->id.'/csv?month=2026-11')->assertOk()->streamedContent();
        $this->assertStringContainsString('expected_seconds;244800', $csv);
        $this->assertStringContainsString('base_cents;70000', $csv);
        $this->get('/reports/'.$this->tenant->id.'/pdf?month=2026-11')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_additive_migration_preserves_legacy_activation_and_approval(): void
    {
        $activation = $this->activate('2026-11');
        $approval = Approval::create(['tenant_id' => $this->tenant->id, 'month' => '2026-11-01', 'title' => 'Storico', 'description' => 'Storico', 'minutes' => 60, 'amount_cents' => 3000]);
        $before = $this->preview('2026-11');
        $migration = require database_path('migrations/2026_11_10_000300_weekly_contracts.php');
        $migration->down();
        $this->assertDatabaseHas('activations', ['id' => $activation->id, 'included_minutes' => 300, 'fee_cents' => 15000]);
        $migration->up();
        $this->assertNull($activation->fresh()->work_schedule);
        $this->assertNull($approval->fresh()->extra_package);
        $this->assertSame($before, $this->preview('2026-11'));
    }

    public function test_multiple_packages_do_not_duplicate_extra_time(): void
    {
        $this->weekly();
        $activation = $this->activate('2026-09', ['fee_cents' => 70000, 'hourly_rate_cents' => 0]);
        $this->work->update(['uses_package' => false]);
        $this->entry(180, '2026-09-01T09:00');
        foreach ([0, 1] as $index) {
            $this->post('/approvals', ['tenant_id' => $this->tenant->id, 'month' => '2026-09', 'title' => 'Extra', 'description' => 'Test', 'minutes' => 60, 'amount' => '100', 'extra_choice' => $activation->id.':'.$index])->assertSessionHasNoErrors();
            Approval::latest('id')->firstOrFail()->update(['status' => 'approved']);
        }
        $p = $this->preview('2026-09');
        $this->assertSame(7200, $p['approved_extra_seconds']);
        $this->assertSame(3600, $p['pending_seconds']);
        $this->assertSame(2470, $p['extra_cents']);
    }

    public function test_calendar_handles_leap_year_and_rejects_payg_and_bad_packages(): void
    {
        $this->assertSame(17 * 240, ContractSchedule::monthlyMinutes(Billing::month('2028-02'), [1 => 240, 2 => 240, 3 => 240, 4 => 240]));
        $data = $this->contractData();
        $data['model'] = 'payg';
        $data['fee_cents'] = '0';
        $this->post('/manage/contracts', $data + ['weekly_minutes' => 240, 'work_schedule' => [1 => 240]])->assertSessionHasErrors('weekly_minutes');
        $this->post('/manage/contracts', $this->contractData() + ['extra_packages' => [['name' => 'Incompleto', 'minutes' => 60]]])->assertSessionHasErrors('extra_packages.0.price');
        $this->post('/manage/contracts', $this->contractData() + ['extra_packages' => ['invalid']])->assertSessionHasErrors('extra_packages.0');
    }

    public function test_consolidation_preserves_calendar_and_prices(): void
    {
        $this->weekly();
        $this->activate('2026-09', ['fee_cents' => 70000]);
        $this->entry(240, '2026-09-01T09:00');
        $summary = app(Billing::class)->finalize($this->tenant->id, '2026-09');
        $this->contract->update(['weekly_minutes' => null, 'work_schedule' => [], 'fee_cents' => 1]);
        $this->assertSame($summary->snapshot, array_diff_key($this->preview('2026-09'), ['finalized' => true]));
    }
}
