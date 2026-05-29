<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_call_logs') || Schema::hasColumn('ai_call_logs', 'metadata')) {
            return;
        }

        Schema::table('ai_call_logs', function (Blueprint $table): void {
            $table->json('metadata')->nullable()->after('error_message');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_call_logs') || ! Schema::hasColumn('ai_call_logs', 'metadata')) {
            return;
        }

        Schema::table('ai_call_logs', function (Blueprint $table): void {
            $table->dropColumn('metadata');
        });
    }
};
