<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Project;

class ApplicationDetailsTest extends HubTestCase
{
    public function test_details_are_saved_and_private_fields_are_admin_only(): void
    {
        $data = ['tenant_id' => $this->tenant->id, 'name' => 'Applicativo', 'status' => 'active', 'production_url' => 'https://example.test', 'staging_url' => 'https://staging.example.test', 'technologies' => 'PHP', 'hosting' => 'Provider verificato', 'environments' => 'test, sviluppo', 'release_version' => '1.2', 'last_released_on' => '2026-10-01', 'repository_url' => 'https://git.example.test/privato', 'technical_notes' => 'NOTA_RISERVATA'];
        $this->post('/manage/applications', $data)->assertSessionHasNoErrors();
        $app = Application::latest('id')->firstOrFail();
        $this->assertSame('1.2', $app->release_version);
        $this->assertSame('2026-10-01', $app->last_released_on->format('Y-m-d'));
        $this->get('/manage/applications/'.$app->id)->assertOk()->assertSee('NOTA_RISERVATA')->assertSee($data['repository_url']);
        $this->actingAs($this->client)->get('/manage/applications/'.$app->id)->assertOk()->assertSee('PHP')->assertDontSee('NOTA_RISERVATA')->assertDontSee($data['repository_url']);
        $this->put('/manage/applications/'.$app->id, $data)->assertForbidden();
        $this->actingAs($this->otherClient)->get('/manage/applications/'.$app->id)->assertNotFound();
        $this->assertArrayNotHasKey('repository_url', $app->toArray());
    }

    public function test_malformed_url_values_return_validation_errors(): void
    {
        foreach (['production_url', 'staging_url', 'repository_url'] as $field) {
            $this->postJson('/manage/applications', ['tenant_id' => $this->tenant->id, 'name' => 'Invalid URL', 'status' => 'active', $field => ['invalid']])
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
    }

    public function test_invalid_urls_dates_and_cross_tenant_projects_are_rejected(): void
    {
        $data = ['tenant_id' => $this->tenant->id, 'name' => 'Applicativo', 'status' => 'active'];
        foreach (['https://user:password@example.test', 'https://example.test?token=secret', 'javascript:alert(1)'] as $url) {
            $this->post('/manage/applications', $data + ['repository_url' => $url])->assertSessionHasErrors('repository_url');
        }
        $this->post('/manage/applications', $data + ['last_released_on' => '2099-01-01'])->assertSessionHasErrors('last_released_on');
        $project = Project::create(['tenant_id' => $this->other->id, 'name' => 'Altro']);
        $this->post('/manage/applications', $data + ['project_id' => $project->id])->assertSessionHasErrors('project_id');
        $this->post('/manage/applications', $data)->assertSessionHasNoErrors();
        $this->assertNull(Application::latest('id')->first()->production_url);
    }
}
