<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_generation_jobs')) {
            return;
        }

        Schema::table('ai_generation_jobs', function (Blueprint $table): void {
            if (! Schema::hasColumn('ai_generation_jobs', 'phase')) {
                $table->string('phase')->nullable()->after('status');
            }

            if (! Schema::hasColumn('ai_generation_jobs', 'phase_message')) {
                $table->string('phase_message')->nullable()->after('phase');
            }

            if (! Schema::hasColumn('ai_generation_jobs', 'model_mode')) {
                $table->string('model_mode')->default('auto')->after('phase_message');
            }

            if (! Schema::hasColumn('ai_generation_jobs', 'requested_model_config_id')) {
                $table->foreignId('requested_model_config_id')->nullable()->after('model_mode')->constrained('model_configs')->nullOnDelete();
            }

            if (! Schema::hasColumn('ai_generation_jobs', 'context_chars')) {
                $table->unsignedInteger('context_chars')->default(0)->after('skill_snapshot');
            }

            if (! Schema::hasColumn('ai_generation_jobs', 'history_chars')) {
                $table->unsignedInteger('history_chars')->default(0)->after('context_chars');
            }

            if (! Schema::hasColumn('ai_generation_jobs', 'total_input_chars')) {
                $table->unsignedInteger('total_input_chars')->default(0)->after('history_chars');
            }

            if (! Schema::hasColumn('ai_generation_jobs', 'model_started_at')) {
                $table->timestamp('model_started_at')->nullable()->after('started_at');
            }

            if (! Schema::hasColumn('ai_generation_jobs', 'model_finished_at')) {
                $table->timestamp('model_finished_at')->nullable()->after('model_started_at');
            }

            if (! Schema::hasColumn('ai_generation_jobs', 'model_elapsed_ms')) {
                $table->unsignedInteger('model_elapsed_ms')->default(0)->after('model_finished_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_generation_jobs')) {
            return;
        }

        Schema::table('ai_generation_jobs', function (Blueprint $table): void {
            foreach ([
                'phase',
                'phase_message',
                'model_mode',
                'requested_model_config_id',
                'context_chars',
                'history_chars',
                'total_input_chars',
                'model_started_at',
                'model_finished_at',
                'model_elapsed_ms',
            ] as $column) {
                if (Schema::hasColumn('ai_generation_jobs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
