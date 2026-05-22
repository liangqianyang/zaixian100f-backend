<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('business_domain', 50)->comment('业务域: system/course/question_bank/exam/order/payment');
            $table->string('business_type', 100)->comment('业务类型，如 admin_user/course/exam');
            $table->string('business_id', 64)->nullable()->comment('业务主键');
            $table->string('action', 50)->comment('操作类型');
            $table->string('description', 255)->comment('操作描述');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人ID');
            $table->string('operator_name', 100)->default('')->comment('操作人名称');
            $table->string('target_type', 100)->nullable()->comment('目标对象类型');
            $table->string('target_id', 64)->nullable()->comment('目标对象ID');
            $table->json('before_values')->nullable()->comment('操作前数据');
            $table->json('after_values')->nullable()->comment('操作后数据');
            $table->json('changed_values')->nullable()->comment('字段变更明细');
            $table->string('ip', 45)->nullable()->comment('客户端IP');
            $table->string('user_agent', 500)->nullable()->comment('User Agent');
            $table->string('request_id', 64)->nullable()->comment('请求ID');
            $table->timestamps();

            $table->index(['business_domain', 'business_type']);
            $table->index(['business_domain', 'business_id']);
            $table->index(['operator_id', 'created_at']);
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operation_logs');
    }
};
