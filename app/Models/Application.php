<?php

namespace App\Models;

class Application extends TenantModel
{
    protected $hidden = ['repository_url', 'technical_notes'];

    protected function casts(): array
    {
        return ['last_released_on' => 'date'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
