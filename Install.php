<?php

namespace App\Apps\CmsproMaps;

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 地图应用 · 安装 / 卸载 / 升级脚本
 *
 * 迁移兜底使用 __DIR__ 定位文件，绕过 Windows 下 Artisan 迁移路径解析失败问题；
 * 配置同步以 manifest.json 为唯一基准，保留用户已设置的 value。
 */
class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
        $this->removeConfigs();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->removeObsoleteFiles($fromVersion);
    }

    /**
     * 清理升级解压覆盖后残留的废弃文件。
     *
     * 1.0.0 开发期曾把前台视图从 Views/Home/ 平铺迁入 Views/Home/maps/，
     * 旧路径文件一旦残留可能被视图查找命中，须在升级时显式删除。
     * 仅清理应用源码文件，storage/、public/uploads/ 等运行时数据不在范围内。
     */
    protected function removeObsoleteFiles(string $fromVersion): void
    {
        if (version_compare($fromVersion, '1.0.1', '>=')) {
            return;
        }

        $obsolete = [
            'Views/Home/index.blade.php',
            'Views/Home/embed.blade.php',
            'Views/Home/closed.blade.php',
        ];

        foreach ($obsolete as $relative) {
            $path = __DIR__ . '/' . $relative;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /** 迁移兜底：执行成功后写入 migrations 表记录，避免系统重复执行。 */
    protected function runMigrations(): void
    {
        foreach (glob(__DIR__ . '/Migrations/*.php') ?: [] as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            if (DB::table('migrations')->where('migration', $name)->exists()) {
                continue;
            }

            $migration = require $file;
            if (! method_exists($migration, 'up')) {
                continue;
            }

            try {
                $migration->up();
                DB::table('migrations')->insert([
                    'migration' => $name,
                    'batch'     => (int) DB::table('migrations')->max('batch') + 1,
                ]);
            } catch (\Throwable $e) {
                Log::error('地图应用迁移执行失败', [
                    'app'   => ServiceProvider::APP_ID,
                    'file'  => basename($file),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /** 卸载回滚兜底：逆序执行 down() 并删除 migrations 表记录。 */
    protected function rollbackMigrations(): void
    {
        foreach (array_reverse(glob(__DIR__ . '/Migrations/*.php') ?: []) as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            if (! DB::table('migrations')->where('migration', $name)->exists()) {
                continue;
            }

            $migration = require $file;
            if (! method_exists($migration, 'down')) {
                continue;
            }

            try {
                $migration->down();
                DB::table('migrations')->where('migration', $name)->delete();
            } catch (\Throwable $e) {
                Log::error('地图应用迁移回滚失败', [
                    'app'   => ServiceProvider::APP_ID,
                    'file'  => basename($file),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * 三向同步配置：新增项写默认值、已有项只更新结构保留用户 value、移除项清理残留。
     * 以 manifest.json 为唯一基准，禁止硬编码配置定义。
     */
    protected function seedDefaultConfigs(): void
    {
        if (! class_exists(ConfigGroup::class) || ! class_exists(ConfigItem::class)) {
            return;
        }

        $manifestPath = __DIR__ . '/manifest.json';
        if (! file_exists($manifestPath)) {
            return;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $prefix = ServiceProvider::CONFIG_CODE_PREFIX;
        $manifestCodes = [];

        foreach ($manifest['config_groups'] ?? [] as $groupDef) {
            $group = ConfigGroup::updateOrCreate(
                ['code' => $prefix . $groupDef['name']],
                [
                    'name'   => $groupDef['title'],
                    'app_id' => ServiceProvider::APP_ID,
                    'sort'   => 0,
                    'status' => 1,
                ]
            );

            foreach ($groupDef['items'] ?? [] as $index => $item) {
                $code = $prefix . $item['name'];
                $manifestCodes[] = $code;

                $existing = ConfigItem::where('code', $code)->first();
                if ($existing) {
                    // 已有记录只更新结构，绝不覆盖用户设置的 value
                    $existing->update([
                        'group_id' => $group->id,
                        'name'     => $item['title'] ?? $item['name'],
                        'type'     => $item['type'] ?? 'text',
                        'tips'     => $item['tips'] ?? '',
                        'sort'     => $index,
                        'status'   => 1,
                    ]);
                } else {
                    ConfigItem::create([
                        'code'     => $code,
                        'group_id' => $group->id,
                        'name'     => $item['title'] ?? $item['name'],
                        'type'     => $item['type'] ?? 'text',
                        'value'    => $item['value'] ?? '',
                        'tips'     => $item['tips'] ?? '',
                        'sort'     => $index,
                        'status'   => 1,
                    ]);
                }
            }
        }

        ConfigItem::where('code', 'like', $prefix . '%')
            ->whereNotIn('code', $manifestCodes)
            ->delete();

        ConfigGroup::where('app_id', ServiceProvider::APP_ID)
            ->whereDoesntHave('items')
            ->delete();
    }

    /** 卸载时清理本应用全部配置组与配置项。 */
    protected function removeConfigs(): void
    {
        if (! class_exists(ConfigItem::class) || ! class_exists(ConfigGroup::class)) {
            return;
        }

        ConfigItem::where('code', 'like', ServiceProvider::CONFIG_CODE_PREFIX . '%')->delete();
        ConfigGroup::where('app_id', ServiceProvider::APP_ID)->delete();
    }
}
