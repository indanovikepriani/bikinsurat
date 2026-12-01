<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->unique();
            $table->string('letter_id')->nullable();
            $table->string('letter_title');
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('pending');
            $table->string('provider', 20)->default('simulated');
            $table->text('qr_payload')->nullable();
            $table->text('qr_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
