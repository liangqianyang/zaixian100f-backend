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
        Schema::create('casbin_rules', function (Blueprint $table) {
            $table->id()->comment('主键ID');
            $table->string('ptype', 255)->default('')->comment('策略类型');
            $table->string('v0', 255)->default('')->comment('角色');
            $table->string('v1', 255)->default('')->comment('权限/资源');
            $table->string('v2', 255)->default('')->comment('动作');
            $table->string('v3', 255)->default('')->comment('扩展字段');
            $table->string('v4', 255)->default('')->comment('扩展字段');
            $table->string('v5', 255)->default('')->comment('扩展字段');
            $table->timestamp('created_at')->useCurrent()->comment('创建时间');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->comment('更新时间');

            $table->index(['ptype', 'v0', 'v1']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `casbin_rules` COMMENT 'Casbin规则表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('casbin_rules');
    }
};
