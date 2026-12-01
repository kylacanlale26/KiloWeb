<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weight_readings', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 100);
            $table->decimal('weight_kg', 10, 3);
            $table->timestamp('measured_at')->useCurrent();
            $table->timestamps();
            $table->index(['device_id', 'measured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_readings');
    }
};
