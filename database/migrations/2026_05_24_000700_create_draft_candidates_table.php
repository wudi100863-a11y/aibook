<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draft_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('story_node_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('task_type');
            $table->string('title');
            $table->longText('content');
            $table->string('status')->default('pending');
            $table->json('context_snapshot')->nullable();
            $table->timestamps();

            $table->index(['novel_project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draft_candidates');
    }
};
