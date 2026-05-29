<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('base_url')->default('https://api.wucat.cc/v1');
            $table->text('api_key')->nullable();
            $table->string('model');
            $table->string('purpose')->default('general');
            $table->unsignedInteger('prompt_cost_per_1k_tokens_cents')->default(0);
            $table->unsignedInteger('completion_cost_per_1k_tokens_cents')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('options')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_configs');
    }
};
