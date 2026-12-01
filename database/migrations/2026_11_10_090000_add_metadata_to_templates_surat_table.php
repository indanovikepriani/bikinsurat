<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('templates_surat', function (Blueprint $table) {
            $table->text('deskripsi')->nullable();
            $table->string('icon')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_pinned')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('templates_surat', function (Blueprint $table) {
            $table->dropColumn(['deskripsi', 'icon', 'sort_order', 'is_pinned']);
        });
    }
};
