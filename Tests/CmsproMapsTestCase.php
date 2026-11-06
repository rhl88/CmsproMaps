<?php

namespace App\Apps\CmsproMaps\Tests;

use App\Apps\CmsproMaps\Install;
use App\Apps\CmsproMaps\ServiceProvider;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 地图应用 · 测试基类
 *
 * 说明：
 * 1. 应用迁移通过 Install::install() 幂等建表并写入 migrations 表记录；
 * 2. 测试环境不执行框架的应用安装同步，需手动预置 manifest 声明的配置组与配置项；
 * 3. 应用 ServiceProvider 仅对已安装应用自动注册，测试环境需手动注册以加载路由与视图。
 */
abstract class CmsproMapsTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new Install())->install();
        $this->seedAppConfigs();
        $this->registerAppProvider();
    }

    /** 预置 manifest.json 声明的全部配置组与配置项（测试环境框架不执行安装同步）。 */
    protected function seedAppConfigs(): void
    {
        $manifestPath = base_path('app/Apps/CmsproMaps/manifest.json');
        if (! file_exists($manifestPath)) {
            return;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $appId = $manifest['id'] ?? 'cmspro.maps';
        $prefix = 'app_' . str_replace('.', '_', $appId) . '_';

        foreach ($manifest['config_groups'] ?? [] as $group) {
            $groupModel = ConfigGroup::firstOrCreate(
                ['code' => $prefix . ($group['name'] ?? '')],
                [
                    'name'   => $group['title'] ?? ($group['name'] ?? ''),
                    'app_id' => $appId,
                    'sort'   => 0,
                    'status' => 1,
                ]
            );

            foreach ($group['items'] ?? [] as $index => $item) {
                ConfigItem::firstOrCreate(
                    ['code' => $prefix . $item['name']],
                    [
                        'group_id' => $groupModel->id,
                        'name'     => $item['title'] ?? $item['name'],
                        'type'     => $item['type'] ?? 'text',
                        'value'    => $item['value'] ?? '',
                        'tips'     => $item['tips'] ?? '',
                        'sort'     => $index,
                        'status'   => 1,
                    ]
                );
            }
        }
    }

    /** 手动注册应用 ServiceProvider（加载三终端路由与视图命名空间）。 */
    protected function registerAppProvider(): void
    {
        $provider = $this->app->register(ServiceProvider::class);
        if ($provider && method_exists($provider, 'boot')) {
            $this->app->call([$provider, 'boot']);
        }
    }

    /** 写入一个配置项（明文，供测试构造场景），并清除应用配置缓存。 */
    protected function setConfig(string $key, string $value): void
    {
        ConfigItem::where('code', 'app_cmspro_maps_' . $key)->update(['value' => $value]);
        cmspro_maps_forget_config_cache([$key]);
    }

    /** 构造并登录一个超管管理员。 */
    protected function actingAdmin(): AdminUser
    {
        $admin = AdminUser::create([
            'username' => 'admin_' . uniqid(),
            'password' => bcrypt('123456'),
            'name'     => '测试管理员',
            'status'   => 1,
        ]);

        $role = AdminRole::firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name'        => '超级管理员',
                'description' => '系统内置超级管理员',
                'parent_id'   => 0,
                'sort'        => 0,
                'status'      => 1,
            ]
        );
        $admin->roles()->attach($role->id);
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    /** 构造并登录一个前台用户。 */
    protected function actingUser(): User
    {
        $user = User::create([
            'username' => 'user_' . uniqid(),
            'password' => bcrypt('123456'),
            'nickname' => '测试用户',
            'status'   => 1,
        ]);
        $this->actingAs($user, 'web');

        return $user;
    }
}
