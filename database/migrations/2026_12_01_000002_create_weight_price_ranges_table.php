<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weight_price_ranges', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('min_weight_grams');
            $table->unsignedInteger('max_weight_grams');
            $table->decimal('price', 10, 2);
            $table->decimal('price_per_kg', 10, 4)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'min_weight_grams', 'max_weight_grams']);
        });
        Schema::create('weighings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('weight_reading_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('weight_kg', 10, 3);
            $table->string('range_label')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->timestamp('weighed_at');
            $table->timestamps();
            $table->index(['user_id', 'weighed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weighings');
        Schema::dropIfExists('weight_price_ranges');
    }
};
