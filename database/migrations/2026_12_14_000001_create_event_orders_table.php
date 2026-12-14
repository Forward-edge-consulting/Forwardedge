<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One row per paid-event registration attempt. The registrant's answers live in the linked form response. */
    public function up(): void
    {
        Schema::create('event_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('form_submission_id')->nullable()->constrained('form_submissions')->nullOnDelete();
            $table->string('reference', 64)->unique();
            $table->string('name')->nullable();
            $table->string('email');
            $table->unsignedBigInteger('amount_kobo');
            $table->string('currency', 3)->default('NGN');
            $table->string('status', 16)->default('pending'); // pending | paid | failed | cancelled | refunded
            $table->string('channel', 30)->nullable();
            $table->string('gateway_response')->nullable();
            $table->string('source', 190)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->boolean('marketing_opt_in')->default(false); // a separate, optional tick: news about future events
            $table->timestamp('receipt_sent_at')->nullable();   // "payment received" email
            $table->timestamp('welcome_sent_at')->nullable();   // "your seat is confirmed" email
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_orders');
    }
};
