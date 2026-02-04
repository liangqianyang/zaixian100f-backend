<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $table) {
            $table->id()->comment('主键ID');
            $table->string('username', 50)->default('')->comment('用户名');
            $table->string('password', 255)->default('')->comment('密码');
            $table->string('realname', 50)->default('')->comment('真实姓名');
            $table->string('email', 100)->default('')->comment('邮箱');
            $table->string('phone', 20)->default('')->comment('手机号');
            $table->string('avatar', 255)->default('')->comment('头像');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1启用 0禁用');
            $table->timestamp('created_at')->useCurrent()->comment('创建时间');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->comment('更新时间');

            $table->unique('username');
            $table->index('status');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `admin_users` COMMENT '后台用户表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_users');
    }
};
