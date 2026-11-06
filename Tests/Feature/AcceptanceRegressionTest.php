<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Http\Middleware\ForceJsonResponse;
use App\Apps\CmsproMaps\Install;
use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Services\SettingService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;

/**
 * 六维度验收问题整改回归测试。
 *
 * 覆盖：普通 POST 校验失败非 3xx、写接口四类验证用例、后端权限拦截、
 * 设置白名单与配置分组、保存清缓存、分页参数、发布排除、升级废弃清单。
 */
class AcceptanceRegressionTest extends CmsproMapsTestCase
{
    /** F62 / 常见问题第1章：普通 post()（不带 JSON Accept）校验失败不得返回 302。 */
    public function test_普通POST校验失败返回JSON而非302(): void
    {
        $this->actingAdmin();

        $res = $this->post('/admin/cmspro/maps/api/markers', $this->markerData(['title' => '']));

        $this->assertNotEquals(302, $res->getStatusCode());
        $this->assertIsArray(json_decode((string) $res->getContent(), true));
        $this->assertSame(40001, $res->json('code'));
        $this->assertDatabaseCount('app_cmspro_maps_markers', 0);
    }

    /** F61：API 路由组已挂载强制 JSON 响应中间件。 */
    public function test_API路由挂载强制JSON响应中间件(): void
    {
        $routes = app('router')->getRoutes()->getRoutes();
        $target = null;
        foreach ($routes as $route) {
            if ($route->uri() === 'admin/cmspro/maps/api/markers' && in_array('POST', $route->methods(), true)) {
                $target = $route;
                break;
            }
        }

        $this->assertNotNull($target);
        $this->assertContains(ForceJsonResponse::class, $target->gatherMiddleware());
    }

    /** F52：逐个必填字段置空均被拦截且不落库。 */
    public function test_逐个必填字段置空均被拦截(): void
    {
        $this->actingAdmin();

        foreach (['title', 'lng', 'lat'] as $field) {
            $res = $this->postJson('/admin/cmspro/maps/api/markers', $this->markerData([$field => '']));
            $this->assertSame(40001, $res->json('code'), $field . ' 置空应被拦截');
        }

        $this->assertDatabaseCount('app_cmspro_maps_markers', 0);
    }

    /** F52：更新必填传空被拦截，原记录保持不变。 */
    public function test_更新必填传空被拦截且原记录不变(): void
    {
        $this->actingAdmin();
        $marker = MapMarker::create($this->markerData());

        $res = $this->putJson('/admin/cmspro/maps/api/markers/' . $marker->id, ['title' => '']);

        $this->assertSame(40001, $res->json('code'));
        $this->assertSame('测试点位', $marker->fresh()->title);
    }

    /** F52：合法空值走默认值，不写入 null。 */
    public function test_合法空值规范化为默认字符串(): void
    {
        $this->actingAdmin();

        $res = $this->postJson('/admin/cmspro/maps/api/markers', $this->markerData([
            'address' => '',
            'phone'   => '',
        ]));

        $res->assertOk()->assertJson(['code' => 0]);
        $marker = MapMarker::first();
        $this->assertSame('', $marker->address);
        $this->assertSame('', $marker->phone);
    }

    /** F50 / I28：无权限管理员不能访问页面与读接口。 */
    public function test_无权限管理员访问页面与读接口被拦截(): void
    {
        $admin = AdminUser::create([
            'username' => 'maps_guest_' . uniqid(),
            'password' => bcrypt('123456'),
            'name'     => '无权限管理员',
            'status'   => 1,
        ]);
        $role = AdminRole::create([
            'code'        => 'maps_guest',
            'name'        => '地图访客',
            'description' => '仅用于权限拦截回归',
            'parent_id'   => 0,
            'sort'        => 0,
            'status'      => 1,
        ]);
        $admin->roles()->attach($role->id);
        $this->actingAs($admin, 'admin');

        $this->get('/admin/cmspro/maps/markers')->assertForbidden();
        $this->get('/admin/cmspro/maps/settings')->assertForbidden();
        $this->getJson('/admin/cmspro/maps/api/markers')->assertJson(['code' => 40301]);
        $this->getJson('/admin/cmspro/maps/api/markers/1')->assertJson(['code' => 40301]);
    }

    /** S8：设置接口只接收白名单字段，未知键不落库。 */
    public function test_设置接口忽略白名单外字段(): void
    {
        $this->actingAdmin();

        $this->putJson('/admin/cmspro/maps/api/settings', [
            'provider'      => 'tencent',
            'unknown_field' => 'injected',
        ])->assertOk()->assertJson(['code' => 0]);

        $this->assertDatabaseMissing('config_items', ['code' => 'app_cmspro_maps_unknown_field']);
    }

    /** S8 / 常见问题第8章：新建配置项归到 manifest 声明的分组，而非第一个分组。 */
    public function test_新建服务端配置项归入manifest声明的分组(): void
    {
        ConfigItem::where('code', 'app_cmspro_maps_tencent_server_key')->delete();

        app(SettingService::class)->set(['tencent_server_key' => 'SERVER-KEY']);

        $serverGroupId = ConfigGroup::where('code', 'app_cmspro_maps_server')->value('id');
        $basicGroupId = ConfigGroup::where('code', 'app_cmspro_maps_basic')->value('id');
        $this->assertNotEquals($basicGroupId, $serverGroupId);
        $this->assertDatabaseHas('config_items', [
            'code'     => 'app_cmspro_maps_tencent_server_key',
            'group_id' => $serverGroupId,
        ]);
    }

    /** I38 / P8：保存后清缓存，配置立即生效。 */
    public function test_设置保存后配置立即生效(): void
    {
        $this->actingAdmin();

        $this->putJson('/admin/cmspro/maps/api/settings', [
            'provider'     => 'tencent',
            'default_zoom' => '15',
        ])->assertOk()->assertJson(['code' => 0]);

        $this->assertSame('15', (string) app(SettingService::class)->get('default_zoom'));
    }

    /** A08：设置页覆盖 manifest 声明的全部三个开关。 */
    public function test_设置页包含全部开关字段(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('name="allow_embed"', false)
            ->assertSee('name="server_api_enabled"', false)
            ->assertSee('name="enable_hook_log"', false);
    }

    /** U48 / 常见问题第13章：分页统一读 per_page。 */
    public function test_后台分页参数per_page生效(): void
    {
        $this->actingAdmin();
        for ($i = 0; $i < 3; $i++) {
            MapMarker::create($this->markerData(['title' => '点位' . $i]));
        }

        $res = $this->getJson('/admin/cmspro/maps/api/markers?per_page=2');

        $res->assertOk()->assertJson(['code' => 0]);
        $this->assertCount(2, $res->json('data'));
        $this->assertSame(3, $res->json('count'));
    }

    /** F39 / S31：发布排除文件覆盖版本库与测试目录。 */
    public function test_发布排除文件覆盖版本库与测试目录(): void
    {
        $path = base_path('app/Apps/CmsproMaps/.exportignore');
        $this->assertFileExists($path);

        $content = (string) file_get_contents($path);
        $this->assertStringContainsString('.git/', $content);
        $this->assertStringContainsString('Tests/', $content);
        $this->assertStringContainsString('tests/', $content);
    }

    /** F59 / 常见问题第14章：升级清理平铺前台视图残留。 */
    public function test_升级清理平铺前台视图残留(): void
    {
        $legacy = base_path('app/Apps/CmsproMaps/Views/Home/index.blade.php');
        file_put_contents($legacy, 'legacy');

        try {
            (new Install())->upgrade('1.0.0', '1.0.1');
            $this->assertFileDoesNotExist($legacy);
        } finally {
            if (is_file($legacy)) {
                @unlink($legacy);
            }
        }
    }

    /** 构造一条合法标注数据。 */
    private function markerData(array $override = []): array
    {
        return array_merge([
            'title'   => '测试点位',
            'lng'     => 116.397428,
            'lat'     => 39.90923,
            'address' => '北京市东城区',
            'status'  => 1,
        ], $override);
    }
}
