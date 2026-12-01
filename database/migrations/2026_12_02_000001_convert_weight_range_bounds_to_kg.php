<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weight_price_ranges', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'min_weight_grams', 'max_weight_grams']);
            $table->renameColumn('min_weight_grams', 'min_weight_kg');
            $table->renameColumn('max_weight_grams', 'max_weight_kg');
        });

        Schema::table('weight_price_ranges', function (Blueprint $table) {
            $table->decimal('min_weight_kg', 10, 3)->change();
            $table->decimal('max_weight_kg', 10, 3)->change();
        });

        DB::table('weight_price_ranges')->update([
            'min_weight_kg' => DB::raw('min_weight_kg / 1000.0'),
            'max_weight_kg' => DB::raw('max_weight_kg / 1000.0'),
        ]);

        Schema::table('weight_price_ranges', function (Blueprint $table) {
            $table->index(['is_active', 'min_weight_kg', 'max_weight_kg']);
        });
    }

    public function down(): void
    {
        Schema::table('weight_price_ranges', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'min_weight_kg', 'max_weight_kg']);
        });

        DB::table('weight_price_ranges')->update([
            'min_weight_kg' => DB::raw('ROUND(min_weight_kg * 1000)'),
            'max_weight_kg' => DB::raw('ROUND(max_weight_kg * 1000)'),
        ]);

        Schema::table('weight_price_ranges', function (Blueprint $table) {
            $table->unsignedInteger('min_weight_kg')->change();
            $table->unsignedInteger('max_weight_kg')->change();
            $table->renameColumn('min_weight_kg', 'min_weight_grams');
            $table->renameColumn('max_weight_kg', 'max_weight_grams');
        });

        Schema::table('weight_price_ranges', function (Blueprint $table) {
            $table->index(['is_active', 'min_weight_grams', 'max_weight_grams']);
        });
    }
};
