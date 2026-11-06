<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE = 'app_cmspro_maps_markers';

    public function up(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            return;
        }

        Schema::create(self::TABLE, function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('title', 120)->comment('标注名称');
            $table->string('category', 50)->default('')->comment('标注分类');
            $table->decimal('lng', 10, 6)->comment('经度，统一采用GCJ-02坐标系存储');
            $table->decimal('lat', 10, 6)->comment('纬度，统一采用GCJ-02坐标系存储');
            $table->string('address', 255)->default('')->comment('详细地址');
            $table->string('contact', 50)->default('')->comment('联系人');
            $table->string('phone', 30)->default('')->comment('联系电话');
            $table->string('image', 255)->default('')->comment('信息窗图片地址');
            $table->string('summary', 500)->default('')->comment('信息窗简介');
            $table->string('link_url', 255)->default('')->comment('信息窗跳转链接');
            $table->string('icon', 50)->default('default')->comment('标注图标标识');
            $table->string('color', 20)->default('#2d7ff9')->comment('标注颜色');
            $table->string('extra', 1000)->default('')->comment('信息窗附加文本');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->integer('sort')->default(0)->comment('排序值，越大越靠前');
            $table->unsignedBigInteger('user_id')->nullable()->comment('归属前台用户ID，关联users表');
            $table->string('source_app', 64)->default('')->comment('来源应用ID，供其他应用写入点位');
            $table->string('source_key', 64)->default('')->comment('来源业务键，供其他应用定位点位');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('status');
            $table->index('category');
            $table->index('user_id');
            $table->index(['source_app', 'source_key']);
        });

        // 表备注：仅 MySQL/MariaDB 支持该语法；SQLite 测试环境由字段备注承载语义
        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `app_cmspro_maps_markers` COMMENT '地图应用位置标注表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists(self::TABLE);
    }
};
