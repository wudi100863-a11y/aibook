<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('world_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_project_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('name');
            $table->text('summary')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['novel_project_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('world_items');
    }
};
