<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weighings', function (Blueprint $table) {
            $table->decimal('gross_weight_kg', 10, 3)->default(0)->after('weight_kg');
            $table->decimal('tare_weight_kg', 10, 3)->default(0)->after('gross_weight_kg');
            $table->decimal('net_weight_kg', 10, 3)->default(0)->after('tare_weight_kg');
        });
        DB::table('weighings')->update([
            'gross_weight_kg' => DB::raw('weight_kg'),
            'net_weight_kg' => DB::raw('weight_kg'),
        ]);
    }

    public function down(): void
    {
        Schema::table('weighings', function (Blueprint $table) {
            $table->dropColumn(['gross_weight_kg', 'tare_weight_kg', 'net_weight_kg']);
        });
    }
};
