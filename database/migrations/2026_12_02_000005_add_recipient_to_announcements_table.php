<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->foreignId('recipient_user_id')->nullable()->after('created_by')->constrained('users')->restrictOnDelete();
            $table->index(['recipient_user_id', 'status', 'publication_at']);
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex(['recipient_user_id', 'status', 'publication_at']);
            $table->dropConstrainedForeignId('recipient_user_id');
        });
    }
};
