<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('summary_id')->nullable()->unique();
            $t->foreign(['summary_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('summaries')->restrictOnDelete();
            $t->string('number', 100);
            $t->string('number_key', 100);
            $t->unsignedSmallInteger('issue_year');
            $t->date('issued_on');
            $t->date('due_on')->nullable();
            $t->unsignedBigInteger('total_cents');
            $t->text('description')->nullable();
            $t->text('admin_notes')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->text('correction_reason')->nullable();
            $t->timestamps();
            $t->unique(['id', 'tenant_id']);
            $t->unique(['tenant_id', 'issue_year', 'number_key']);
            $t->index(['tenant_id', 'issued_on']);
        });
        Schema::create('invoice_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('invoice_id');
            $t->foreign(['invoice_id', 'tenant_id'])->references(['id', 'tenant_id'])->on('invoices')->restrictOnDelete();
            $t->unsignedBigInteger('amount_cents');
            $t->date('paid_on');
            $t->string('method', 100)->nullable();
            $t->string('reference', 180)->nullable();
            $t->text('notes')->nullable();
            $t->uuid('request_key');
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('voided_at')->nullable();
            $t->text('correction_reason')->nullable();
            $t->text('duplicate_reason')->nullable();
            $t->timestamps();
            $t->unique(['invoice_id', 'request_key']);
            $t->index(['tenant_id', 'paid_on']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE invoices ADD CONSTRAINT invoice_positive_total CHECK (total_cents > 0)');
            DB::statement('ALTER TABLE invoice_payments ADD CONSTRAINT payment_positive_amount CHECK (amount_cents > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoices');
    }
};
