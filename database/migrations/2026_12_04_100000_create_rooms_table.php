<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 80)->nullable();
            $table->unsignedSmallInteger('floor');
            $table->unsignedTinyInteger('capacity');
            $table->decimal('monthly_rate', 10, 2);
            $table->string('status', 20)->default('open')->index();
            $table->string('amenities')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
