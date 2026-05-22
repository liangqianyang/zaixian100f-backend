<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('operation_logs') || ! Schema::hasColumn('operation_logs', 'occurred_at')) {
            return;
        }

        Schema::table('operation_logs', function (Blueprint $table): void {
            $table->dropIndex('operation_logs_operator_id_occurred_at_index');
            $table->dropIndex('operation_logs_occurred_at_index');
            $table->dropColumn('occurred_at');
            $table->index(['operator_id', 'created_at']);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('operation_logs') || Schema::hasColumn('operation_logs', 'occurred_at')) {
            return;
        }

        Schema::table('operation_logs', function (Blueprint $table): void {
            $table->dropIndex('operation_logs_operator_id_created_at_index');
            $table->timestamp('occurred_at')->nullable()->index()->after('request_id')->comment('操作发生时间');
            $table->index(['operator_id', 'occurred_at']);
        });
    }
};
