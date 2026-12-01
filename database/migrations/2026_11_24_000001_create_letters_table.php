<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('templates_surat')->nullOnDelete();
            $table->string('letter_id', 100)->unique();
            $table->string('title');
            $table->string('category')->nullable();
            $table->longText('content');
            $table->json('structured')->nullable();
            $table->json('form_data')->nullable();
            $table->json('kop_data')->nullable();
            $table->string('tone_style', 40)->default('formal');
            $table->string('status', 20)->default('draft');
            $table->string('payment_order_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letters');
    }
};
