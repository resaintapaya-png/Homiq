<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            // Set to INV-{id} in the same transaction as the insert.
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('stay_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->date('period'); // first day of the billed month
            $table->date('due_date')->index();
            $table->decimal('rent_amount', 10, 2);
            $table->decimal('electricity_amount', 10, 2)->default(0);
            $table->decimal('water_amount', 10, 2)->default(0);
            $table->decimal('other_amount', 10, 2)->default(0);
            $table->string('other_description', 120)->nullable();
            $table->decimal('total_amount', 10, 2);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['stay_id', 'period']);
            $table->index(['period', 'tenant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
