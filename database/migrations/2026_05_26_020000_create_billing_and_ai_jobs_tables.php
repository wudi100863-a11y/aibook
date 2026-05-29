<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('free_words_per_month')->default(10000);
            $table->unsignedInteger('overdraft_limit_words')->default(3000);
            $table->boolean('free_quota_enabled')->default(true);
            $table->boolean('overdraft_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('billing_plans', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('summary');
            $table->text('description')->nullable();
            $table->unsignedInteger('price_cents')->default(0);
            $table->unsignedInteger('included_words')->default(0);
            $table->unsignedSmallInteger('period_days')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_recommended')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['type', 'is_active', 'sort_order']);
        });

        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('billing_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('active');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('words_granted')->default(0);
            $table->unsignedInteger('words_remaining')->default(0);
            $table->timestamp('last_renewed_at')->nullable();
            $table->timestamps();

            $table->unique('user_id');
            $table->index(['status', 'ends_at']);
        });

        Schema::create('user_quota_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('free_cycle_key')->nullable();
            $table->unsignedInteger('subscription_words_remaining')->default(0);
            $table->unsignedInteger('free_words_remaining')->default(0);
            $table->unsignedInteger('pack_words_remaining')->default(0);
            $table->unsignedInteger('overdraft_used_words')->default(0);
            $table->unsignedInteger('overdraft_limit_words')->default(0);
            $table->unsignedInteger('total_generated_words')->default(0);
            $table->unsignedInteger('total_ai_calls')->default(0);
            $table->timestamp('last_ai_at')->nullable();
            $table->timestamps();

            $table->unique('user_id');
        });

        Schema::create('quota_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_generation_job_id')->nullable();
            $table->string('source');
            $table->string('direction');
            $table->integer('words_delta');
            $table->integer('balance_after_words');
            $table->string('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'source', 'created_at']);
        });

        Schema::create('ai_generation_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_no')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('novel_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('story_node_id')->nullable()->constrained()->nullOnDelete();
            $table->string('task_type');
            $table->longText('instruction');
            $table->json('context_snapshot')->nullable();
            $table->json('history_snapshot')->nullable();
            $table->json('skill_snapshot')->nullable();
            $table->string('status')->default('queued');
            $table->unsignedInteger('reserved_words')->default(0);
            $table->unsignedInteger('reserved_subscription_words')->default(0);
            $table->unsignedInteger('reserved_free_words')->default(0);
            $table->unsignedInteger('reserved_pack_words')->default(0);
            $table->unsignedInteger('reserved_overdraft_words')->default(0);
            $table->unsignedInteger('output_words')->default(0);
            $table->unsignedInteger('consumed_words')->default(0);
            $table->foreignId('model_config_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model')->nullable();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->unsignedInteger('estimated_cost_cents')->default(0);
            $table->unsignedInteger('actual_cost_cents')->default(0);
            $table->foreignId('assistant_message_id')->nullable()->constrained('ai_messages')->nullOnDelete();
            $table->foreignId('draft_candidate_id')->nullable()->constrained()->nullOnDelete();
            $table->text('error_message')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generation_jobs');
        Schema::dropIfExists('quota_ledgers');
        Schema::dropIfExists('user_quota_wallets');
        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('billing_plans');
        Schema::dropIfExists('billing_settings');
    }
};
