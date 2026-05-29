<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('story_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('story_nodes')->cascadeOnDelete();
            $table->string('type');
            $table->string('title');
            $table->text('summary')->nullable();
            $table->text('goal')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['novel_project_id', 'type', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_nodes');
    }
};
