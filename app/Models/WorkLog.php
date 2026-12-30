<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkLog extends Model
{
    protected $fillable = ['tenant_id', 'done_on', 'description', 'minutes'];

    protected function casts(): array
    {
        return ['done_on' => 'date', 'minutes' => 'integer'];
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'tenant_id');
    }
}
