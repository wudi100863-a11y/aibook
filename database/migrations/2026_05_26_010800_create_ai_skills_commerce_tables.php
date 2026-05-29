<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category')->default('writing');
            $table->string('summary');
            $table->text('description')->nullable();
            $table->longText('prompt');
            $table->text('example')->nullable();
            $table->unsignedInteger('price_cents')->default(0);
            $table->unsignedTinyInteger('commission_rate')->default(0);
            $table->boolean('is_official')->default(false);
            $table->boolean('is_core')->default(false);
            $table->boolean('is_recommended')->default(false);
            $table->string('review_status')->default('pending_review');
            $table->string('publish_status')->default('draft');
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['review_status', 'publish_status']);
            $table->index(['category', 'is_official']);
        });

        Schema::create('payment_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->nullableMorphs('payable');
            $table->string('channel');
            $table->unsignedInteger('amount_cents');
            $table->string('currency')->default('CNY');
            $table->string('status')->default('pending');
            $table->string('provider_trade_no')->nullable();
            $table->json('provider_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['channel', 'status']);
        });

        Schema::create('ai_skill_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_skill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_order_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_permanent')->default(true);
            $table->timestamp('purchased_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'ai_skill_id']);
        });

        Schema::create('ai_skill_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_skill_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'ai_skill_id']);
        });

        Schema::create('creator_earning_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('buyer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ai_skill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_order_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('gross_amount_cents');
            $table->unsignedInteger('creator_amount_cents');
            $table->unsignedInteger('platform_amount_cents');
            $table->unsignedTinyInteger('commission_rate');
            $table->string('status')->default('available');
            $table->timestamps();

            $table->index(['creator_user_id', 'status']);
        });

        Schema::create('payout_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('status')->default('pending');
            $table->string('account_name')->nullable();
            $table->string('account_type')->nullable();
            $table->string('account_identifier')->nullable();
            $table->text('user_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_requests');
        Schema::dropIfExists('creator_earning_logs');
        Schema::dropIfExists('ai_skill_favorites');
        Schema::dropIfExists('ai_skill_purchases');
        Schema::dropIfExists('payment_orders');
        Schema::dropIfExists('ai_skills');
    }
};
