<?php

use App\Apps\CmsproMaps\Services\CategoryService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 地图应用 · 标注分类表与标注关联列
 *
 * 采用渐进式迁移：新增 category_id 关联列，保留原 category 列作为分类名称快照，
 * 使既有按名称筛选的前台接口无需改动；改名时由 CategoryService 同步更新快照。
 */
return new class extends Migration
{
    private const TABLE = 'app_cmspro_maps_categories';
    private const MARKERS = 'app_cmspro_maps_markers';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            Schema::create(self::TABLE, function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('name', 50)->comment('分类名称，全表唯一');
                $table->integer('sort')->default(0)->comment('排序值，越大越靠前');
                $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');

                $table->unique('name');
                $table->index(['status', 'sort']);
            });

            // 表备注：仅 MySQL/MariaDB 支持；SQLite 测试环境由字段备注承载语义
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE `app_cmspro_maps_categories` COMMENT '地图应用标注分类表'");
            }
        }

        if (! Schema::hasColumn(self::MARKERS, 'category_id')) {
            Schema::table(self::MARKERS, function (Blueprint $table) {
                $table->unsignedBigInteger('category_id')->nullable()
                    ->comment('关联分类ID；原 category 列保留分类名称快照');
                $table->index('category_id');
            });
        }

        // 存量数据自动导入：把历史 category 名称建成分类并回填关联 ID（幂等）
        app(CategoryService::class)->importLegacyCategories();
    }

    public function down(): void
    {
        Schema::dropIfExists(self::TABLE);

        if (Schema::hasColumn(self::MARKERS, 'category_id')) {
            Schema::table(self::MARKERS, function (Blueprint $table) {
                $table->dropColumn('category_id');
            });
        }
    }
};
