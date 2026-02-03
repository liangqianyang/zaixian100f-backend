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
            $table->unsignedTinyInteger('type')->default(1)->comment('类型 1菜单 2iframe 3按钮');

            // 路由相关
            $table->string('route_name', 100)->default('')->comment('路由名称');
            $table->string('path', 255)->default('')->comment('路由路径');
            $table->string('component', 255)->default('')->comment('组件路径');
            $table->string('redirect', 255)->default('')->comment('路由重定向');

            // 图标相关
            $table->string('icon', 100)->default('')->comment('菜单图标');
            $table->string('right_icon', 100)->default('')->comment('右侧图标');

            // 动画相关
            $table->string('enter_transition', 50)->default('')->comment('进场动画');
            $table->string('leave_transition', 50)->default('')->comment('离场动画');

            // 菜单激活
            $table->string('active_menu', 255)->default('')->comment('菜单激活路径');

            // 显示控制
            $table->boolean('is_show')->default(true)->comment('是否显示菜单');
            $table->boolean('show_parent')->default(true)->comment('是否显示父级菜单');
            $table->boolean('is_cache')->default(false)->comment('是否缓存页面');
            $table->boolean('is_tab')->default(true)->comment('是否显示标签页');
            $table->boolean('is_affix')->default(false)->comment('是否固定标签页');

            // iframe 相关
            $table->string('iframe_url', 500)->default('')->comment('iframe链接地址');
            $table->boolean('iframe_loading')->default(true)->comment('iframe是否显示加载动画');

            // 排序与状态
            $table->unsignedInteger('sort')->default(99)->comment('排序');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1启用 0禁用');

            $table->timestamp('created_at')->useCurrent()->comment('创建时间');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->comment('更新时间');

            $table->unique('code');
            $table->index('parent_id');
            $table->index('type');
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
