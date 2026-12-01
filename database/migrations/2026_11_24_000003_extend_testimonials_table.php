<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            if (! Schema::hasColumn('testimonials', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('testimonials', 'letter_id')) {
                $table->string('letter_id', 100)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('testimonials', 'status')) {
                $table->string('status', 20)->default('pending')->after('letter_title');
            }
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn(['status', 'letter_id', 'user_id']);
        });
    }
};
