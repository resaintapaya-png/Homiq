<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 120)->index();
            $table->string('phone', 30)->index();
            $table->string('email')->nullable();
            $table->string('home_address');
            $table->string('emergency_contact_name', 120);
            $table->string('emergency_contact_phone', 30);
            $table->string('school_or_work', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
