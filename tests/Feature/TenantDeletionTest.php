<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Tenant;

class TenantDeletionTest extends HubTestCase
{
    public function test_only_confirmed_archived_empty_clients_can_be_deleted(): void
    {
        $empty = Tenant::create(['name' => 'Vuoto', 'slug' => 'vuoto', 'status' => 'active']);
        $data = ['confirmation' => 'DELETE:vuoto', 'confirm' => 1];
        $this->delete('/clients/'.$empty->id, $data)->assertSessionHasErrors('confirmation');
        $empty->update(['status' => 'archived']);
        $this->delete('/clients/'.$empty->id, $data)->assertRedirect('/manage/clients');
        $this->assertDatabaseMissing('tenants', ['id' => $empty->id]);
        $log = AuditLog::where('subject_type', 'Tenant')->where('subject_id', $empty->id)->where('event', 'deleted')->firstOrFail();
        $this->assertNull($log->tenant_id);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('vuoto', $log->before['slug']);
        $this->tenant->update(['status' => 'archived']);
        $this->delete('/clients/'.$this->tenant->id, ['confirmation' => 'DELETE:alpha', 'confirm' => 1])->assertSessionHasErrors('confirmation');
        $this->assertDatabaseHas('tenants', ['id' => $this->tenant->id]);
    }

    public function test_clients_cannot_delete_tenants(): void
    {
        $this->actingAs($this->client)->delete('/clients/'.$this->tenant->id, ['confirmation' => 'DELETE:alpha', 'confirm' => 1])->assertForbidden();
    }
}
