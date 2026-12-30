<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\Figures;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HubTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-15 12:00:00');
        CarbonImmutable::setTestNow('2026-12-15 12:00:00');
        $this->actingAs(User::create(['name' => 'Valerio', 'username' => 'valerio', 'email' => 'v@example.test', 'password' => 'Test-Password!123', 'role' => 'super_admin']));
        $this->client = Client::create(['name' => 'Alpha Srl']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function add(array $data = []): Invoice
    {
        $this->post('/fatture', $data + ['tenant_id' => $this->client->id, 'kind' => 'agency', 'total' => '1.000,00', 'issued_on' => '2026-12-01', 'due_on' => '2026-12-31'])->assertSessionHasNoErrors()->assertRedirect();

        return Invoice::latest('id')->first();
    }

    public function test_only_the_owner_can_enter(): void
    {
        $this->post('/logout');
        $this->get('/dashboard')->assertRedirect('/login');
        (new User)->forceFill(['name' => 'Cliente', 'username' => 'cliente', 'email' => 'c@example.test', 'password' => 'Test-Password!123', 'role' => 'client_admin', 'tenant_id' => $this->client->id])->save();
        $this->post('/login', ['login' => 'cliente', 'password' => 'Test-Password!123'])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->actingAs(User::where('username', 'cliente')->first())->get('/dashboard')->assertRedirect('/login');
        $this->post('/login', ['login' => 'valerio', 'password' => 'Test-Password!123'])->assertRedirect('/dashboard');
    }

    public function test_money_is_counted_when_collected_and_thirty_percent_is_set_aside(): void
    {
        $invoice = $this->add();
        $this->assertSame(['collected' => 0, 'reserve' => 0, 'net' => 0, 'open' => 100000, 'overdue' => 0, 'later' => 0], (new Figures)->totals(2026));
        $this->post("/fatture/$invoice->id/incasso", ['amount' => '400', 'paid_on' => '2026-12-10'])->assertSessionHasNoErrors();
        $this->assertSame(['collected' => 40000, 'reserve' => 12000, 'net' => 28000, 'open' => 60000, 'overdue' => 0, 'later' => 0], (new Figures)->totals(2026));
        $this->post("/fatture/$invoice->id/incasso", ['amount' => '600,01', 'paid_on' => '2026-12-10'])->assertSessionHasErrors('amount');
        $this->delete("/fatture/$invoice->id")->assertSessionHasErrors('invoice');
        $this->delete("/fatture/$invoice->id/incasso")->assertSessionHasNoErrors();
        $this->assertSame(0, (new Figures)->totals(2026)['collected']);
        $this->delete("/fatture/$invoice->id")->assertSessionHasNoErrors();
        $this->assertSame(0, Invoice::count());
    }

    public function test_amounts_accept_italian_formats(): void
    {
        foreach (['1500' => 150000, '1.500' => 150000, '1.500,5' => 150050, '1500.50' => 150050, '€ 12.345,67' => 1234567] as $text => $cents) {
            $this->assertSame($cents, hub_cents((string) $text, 'total'));
        }
        foreach (['0', '-5', 'abc', '1,234', ''] as $bad) {
            $this->post('/fatture', ['tenant_id' => $this->client->id, 'kind' => 'agency', 'total' => $bad, 'issued_on' => '2026-12-01'])->assertSessionHasErrors('total');
        }
    }

    public function test_monthly_series_is_created_changed_and_removed_together(): void
    {
        $this->add(['issued_on' => '2027-01-31', 'due_on' => null, 'repeat' => 12, 'number' => '1/27']);
        $all = Invoice::orderBy('issued_on')->get();
        $this->assertCount(12, $all);
        $this->assertSame('2027-02-28', $all[1]->issued_on->toDateString());
        $this->assertSame('2027-12-31', $all[11]->issued_on->toDateString());
        $this->assertSame(['1/27', null], [$all[0]->number, $all[1]->number]);
        $this->put('/fatture/'.$all[5]->id, ['kind' => 'agency', 'total' => '1200', 'issued_on' => $all[5]->issued_on->toDateString(), 'following' => 1])->assertSessionHasNoErrors();
        $this->assertSame(5 * 100000 + 7 * 120000, (int) Invoice::sum('total_cents'));
        $this->delete('/fatture/'.$all[6]->id, ['following' => 1]);
        $this->assertSame(6, Invoice::count());
    }

    public function test_forecast_and_goal(): void
    {
        foreach (range(7, 12) as $m) {
            $this->add(['issued_on' => sprintf('2026-%02d-01', $m), 'due_on' => null, 'paid' => $m < 12, 'paid_on' => $m < 12 ? sprintf('2026-%02d-10', $m) : null]);
        }
        $this->add(['kind' => 'development', 'total' => '3000', 'issued_on' => '2026-10-01', 'due_on' => null, 'paid' => 1, 'paid_on' => '2026-10-15']);
        $figures = new Figures;
        $this->assertSame(['collected' => 800000, 'open' => 100000, 'recurring' => 0, 'one_off' => 0, 'lines' => [], 'total' => 900000], $figures->forecast(2026));
        $next = $figures->forecast(2027);
        $this->assertSame([1200000, 300000, 1500000], [$next['recurring'], $next['one_off'], $next['total']]);
        $plan = $figures->plan(2027, 2400000, $next);
        $this->assertSame([900000, 75000, 1, 3], [$plan['gap'], $plan['gap_monthly'], $plan['recurring_needed'], $plan['projects_needed']]);
        $this->put('/obiettivo', ['year' => 2027, 'target' => '24.000'])->assertSessionHasNoErrors();
        $this->get('/statistiche')->assertOk()->assertSee('24.000,00 €')->assertSee('9.000,00 €');
    }

    public function test_pages_logs_and_exports(): void
    {
        $this->add(['description' => 'Collaborazione', 'admin_notes' => 'NOTA_PRIVATA']);
        $this->post("/clienti/{$this->client->id}/lavori", ['done_on' => '2026-12-02', 'description' => '=Fix login', 'hours' => '1,5'])->assertSessionHasNoErrors();
        $this->assertSame(90, WorkLog::first()->minutes);
        foreach (['/dashboard', '/clienti', '/clienti/nuovo', '/clienti/'.$this->client->id, '/clienti/'.$this->client->id.'?anno=tutti', '/clienti/'.$this->client->id.'/modifica', '/fatture/nuova', '/fatture/'.Invoice::first()->id, '/lavori/1', '/statistiche', '/statistiche?obiettivo=2026', '/health'] as $url) {
            $this->get($url)->assertOk();
        }
        $csv = $this->get("/clienti/{$this->client->id}/riepilogo/csv")->assertOk()->streamedContent();
        $this->assertStringContainsString('NOTA_PRIVATA', $csv);
        $this->assertStringContainsString("'=Fix login", $csv);
        $this->assertStringStartsWith('%PDF', $this->get("/clienti/{$this->client->id}/riepilogo/pdf")->assertOk()->getContent());
        foreach (['/team', '/billing', '/manage/tickets', '/audit', '/documents'] as $old) {
            $this->get($old)->assertNotFound();
        }
    }
}
