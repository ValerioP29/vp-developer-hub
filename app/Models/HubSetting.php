<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HubSetting extends Model
{
    protected $fillable = ['reserve_basis_points'];

    protected function casts(): array
    {
        return ['reserve_basis_points' => 'integer'];
    }

    public static function reserveBasisPoints(): int
    {
        return self::findOrFail(1)->reserve_basis_points;
    }
}
