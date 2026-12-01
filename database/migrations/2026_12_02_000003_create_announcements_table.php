<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 160);
            $table->text('content');
            $table->string('category', 40);
            $table->string('status', 20)->default('Draft');
            $table->timestamp('publication_at')->nullable();
            $table->date('expiration_date')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('attachment_type')->nullable();
            $table->timestamps();
            $table->index(['status', 'publication_at', 'expiration_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
