<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('novel_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('genre')->nullable();
            $table->string('status')->default('draft');
            $table->text('premise')->nullable();
            $table->text('style_guide')->nullable();
            $table->unsignedInteger('target_words')->default(1000000);
            $table->unsignedInteger('current_words')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('novel_projects');
    }
};
