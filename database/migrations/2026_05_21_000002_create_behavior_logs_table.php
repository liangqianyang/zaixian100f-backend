<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('behavior_logs', function (Blueprint $table): void {
            $table->increments('id')->comment('主键');
            $table->string('action_name', 100)->comment('行为ID');
            $table->string('action_label', 100)->default('')->comment('行为名称');
            $table->unsignedBigInteger('user_id')->default(0)->comment('执行用户ID');
            $table->string('user_name', 100)->default('')->comment('执行用户名称');
            $table->string('path', 255)->default('')->comment('请求路径');
            $table->string('method', 20)->default('')->comment('请求方法');
            $table->unsignedSmallInteger('status_code')->default(0)->comment('响应状态码');
            $table->string('request_id', 64)->default('')->comment('请求ID');
            $table->text('data')->nullable()->comment('补充数据，JSON格式');
            $table->string('ip', 45)->default('')->comment('IP');
            $table->string('user_agent', 360)->default('')->comment('User-Agent');
            $table->timestamp('created_at')->useCurrent()->comment('操作时间');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('user_id', 'idx_user_id');
            $table->index('created_at', 'idx_created_at');
            $table->index('action_name', 'idx_action_name');
            $table->index('request_id', 'idx_request_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `behavior_logs` COMMENT '系统行为日志表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('behavior_logs');
    }
};
