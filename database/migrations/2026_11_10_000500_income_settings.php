<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('reserve_basis_points')->default(3000);
            $t->timestamps();
        });
        DB::table('hub_settings')->insert(['id' => 1, 'reserve_basis_points' => 3000, 'created_at' => now(), 'updated_at' => now()]);
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE hub_settings ADD CONSTRAINT reserve_percentage_range CHECK (reserve_basis_points BETWEEN 0 AND 10000)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_settings');
    }
};
