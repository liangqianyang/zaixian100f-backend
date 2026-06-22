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
        Schema::create('configs', function (Blueprint $table) {
            $table->id()->comment('主键ID');
            $table->unsignedTinyInteger('env')->default(0)->comment('环境 0common 1dev 2test 3prod');
            $table->string('group', 64)->default('')->comment('分组标签');
            $table->string('key', 128)->default('')->comment('配置键');
            $table->text('value')->nullable()->comment('值；敏感项为加密密文');
            $table->boolean('is_secret')->default(false)->comment('是否敏感(加密)');
            $table->unsignedTinyInteger('type')->default(1)->comment('值类型 1string 2int 3bool 4json');
            $table->string('description', 255)->default('')->comment('说明');
            $table->timestamp('created_at')->useCurrent()->comment('创建时间');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate()->comment('更新时间');

            $table->unique(['env', 'group', 'key'], 'uk_env_group_key');
            $table->index('group');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `configs` COMMENT '系统配置表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configs');
    }
};
