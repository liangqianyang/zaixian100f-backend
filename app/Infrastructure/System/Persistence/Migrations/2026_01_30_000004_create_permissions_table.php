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
        Schema::create('permissions', function (Blueprint $table) {
            $table->id()->comment('主键ID');
            $table->unsignedBigInteger('menu_id')->default(0)->comment('关联菜单ID');
            $table->string('name', 100)->default('')->comment('权限名称');
            $table->string('code', 100)->default('')->comment('权限编码');
            $table->string('description', 255)->default('')->comment('权限描述');
            $table->unsignedTinyInteger('type')->default(1)->comment('类型 1菜单访问 2按钮操作 3接口访问');
            $table->string('path', 255)->default('')->comment('接口路径');
            $table->string('method', 20)->default('')->comment('请求方法');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1启用 0禁用');
            $table->timestamp('created_at')->useCurrent()->comment('创建时间');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->comment('更新时间');

            $table->unique('code');
            $table->index('menu_id');
            $table->index('status');
            $table->index('sort');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `permissions` COMMENT '权限表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
