<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->date('move_in_date');
            $table->date('move_out_date')->nullable();
            $table->decimal('monthly_rate', 10, 2);
            $table->decimal('deposit_amount', 10, 2)->default(0);
            $table->string('deposit_status', 20)->default('held');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'move_out_date']);
            $table->index(['tenant_id', 'move_out_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stays');
    }
};
