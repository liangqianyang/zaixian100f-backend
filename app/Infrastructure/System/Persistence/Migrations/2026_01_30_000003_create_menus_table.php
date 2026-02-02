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
        Schema::create('menus', function (Blueprint $table) {
            $table->id()->comment('主键ID');
            $table->unsignedBigInteger('parent_id')->default(0)->comment('父级ID');
            $table->string('code', 50)->default('')->comment('菜单编码');
            $table->string('name', 50)->default('')->comment('菜单名称');
            $table->string('path', 255)->default('')->comment('路由路径');
            $table->string('component', 255)->default('')->comment('组件路径');
            $table->string('icon', 50)->default('')->comment('图标');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->unsignedTinyInteger('type')->default(1)->comment('类型 1目录 2菜单');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1启用 0禁用');
            $table->timestamp('created_at')->useCurrent()->comment('创建时间');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->comment('更新时间');

            $table->unique('code');
            $table->index('parent_id');
            $table->index('status');
            $table->index('sort');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `menus` COMMENT '菜单表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
