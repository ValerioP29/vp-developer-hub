<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['contracts', 'activations'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedInteger('weekly_minutes')->nullable();
                $table->json('work_schedule')->nullable();
                $table->json('extra_packages')->nullable();
            });
        }
        Schema::table('approvals', function (Blueprint $table) {
            $table->json('extra_package')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('approvals', fn (Blueprint $table) => $table->dropColumn('extra_package'));
        foreach (['activations', 'contracts'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['weekly_minutes', 'work_schedule', 'extra_packages']));
        }
    }
};
