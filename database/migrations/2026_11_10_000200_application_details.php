<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            foreach (['production_url', 'staging_url', 'repository_url'] as $column) {
                $table->string($column, 2048)->nullable();
            }
            $table->text('technologies')->nullable();
            $table->string('hosting')->nullable();
            $table->string('environments')->nullable();
            $table->string('release_version')->nullable();
            $table->date('last_released_on')->nullable();
            $table->text('technical_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['production_url', 'staging_url', 'repository_url', 'technologies', 'hosting', 'environments', 'release_version', 'last_released_on', 'technical_notes']);
        });
    }
};
