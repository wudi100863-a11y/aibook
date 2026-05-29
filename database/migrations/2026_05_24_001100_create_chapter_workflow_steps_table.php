<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapter_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->string('step_key', 80);
            $table->string('status', 40)->default('pending');
            $table->string('title', 120);
            $table->text('result_summary')->nullable();
            $table->foreignId('ai_message_id')->nullable()->constrained('ai_messages')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['chapter_id', 'step_key']);
            $table->index(['novel_project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapter_workflow_steps');
    }
};
