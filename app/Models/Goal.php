<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Goal extends Model
{
    protected $fillable = ['year', 'target_cents'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'target_cents' => 'integer'];
    }
}
