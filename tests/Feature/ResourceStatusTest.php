<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Support\Resources;

class ResourceStatusTest extends HubTestCase
{
    public function test_client_filters_return_only_matching_records(): void
    {
        foreach (['active', 'suspended', 'archived'] as $status) {
            $this->tenant->update(['status' => $status]);
            $this->get('/manage/clients?status='.$status)->assertOk()->assertViewHas('records', function ($records) use ($status) {
                return $records->contains('id', $this->tenant->id) && $records->every(fn ($record) => $record->status === $status);
            });
        }
    }

    public function test_resource_badges_preserve_their_own_status_labels(): void
    {
        $project = Project::create(['tenant_id' => $this->tenant->id, 'name' => 'Progetto pianificato', 'status' => 'planned']);
        $this->get('/manage/projects')->assertOk()->assertSee('Pianificato');
        $this->get('/interventions/'.$this->work->id)->assertOk()->assertSee('Da iniziare')->assertDontSee('Pianificato');
        $this->assertSame('In lavorazione', Resources::label('in_progress'));
    }

    public function test_project_states_are_independent_from_client_states(): void
    {
        foreach (array_keys(Resources::projectStatuses()) as $status) {
            $this->post('/manage/projects', ['tenant_id' => $this->tenant->id, 'name' => 'Progetto', 'status' => $status])->assertSessionHasNoErrors();
            $this->assertSame($status, Project::latest('id')->first()->status);
        }
        $this->post('/manage/projects', ['tenant_id' => $this->tenant->id, 'name' => 'Progetto', 'status' => 'active'])->assertSessionHasErrors('status');
        $this->actingAs($this->client)->post('/manage/projects', ['tenant_id' => $this->tenant->id, 'name' => 'Progetto', 'status' => 'planned'])->assertForbidden();
    }
}
