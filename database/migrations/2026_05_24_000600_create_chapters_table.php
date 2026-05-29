<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('story_node_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->longText('content')->nullable();
            $table->text('summary')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('word_count')->default(0);
            $table->timestamps();

            $table->index(['novel_project_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapters');
    }
};
