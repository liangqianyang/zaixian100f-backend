<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admin_user_roles', function (Blueprint $table) {
            $table->id()->comment('主键ID');
            $table->unsignedBigInteger('admin_user_id')->default(0)->comment('后台用户ID');
            $table->unsignedBigInteger('role_id')->default(0)->comment('角色ID');
            $table->timestamp('created_at')->useCurrent()->comment('创建时间');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->comment('更新时间');

            $table->unique(['admin_user_id', 'role_id']);
            $table->index('admin_user_id');
            $table->index('role_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `admin_user_roles` COMMENT '后台用户角色关联表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_user_roles');
    }
};
