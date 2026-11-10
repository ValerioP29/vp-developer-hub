<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('projects')->where('status', 'active')->update(['status' => 'in_progress']);
        Schema::table('projects', function (Blueprint $table) {
            $table->string('status')->default('planned')->change();
        });
    }

    public function down(): void
    {
        // Preserve specific states on rollback rather than discard their meaning.
        Schema::table('projects', function (Blueprint $table) {
            $table->string('status')->default('active')->change();
        });
    }
};
