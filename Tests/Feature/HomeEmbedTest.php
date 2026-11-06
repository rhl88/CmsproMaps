<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Services\SettingService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 前台独立展示页、iframe 嵌入页与公开接口功能测试。
 */
class HomeEmbedTest extends CmsproMapsTestCase
{
    public function test_前台独立展示页可访问(): void
    {
        $this->get('/cmspro-maps')->assertOk()->assertSee('地图');
    }

    public function test_未配置密钥时展示友好提示而非空白或报错(): void
    {
        app(SettingService::class)->set(['tencent_js_key' => '', 'amap_js_key' => '', 'baidu_js_ak' => '']);

        $this->get('/cmspro-maps')
            ->assertOk()
            ->assertSee('未配置地图密钥');
    }

    public function test_配置密钥后页面输出官方SDK地址与统一组件(): void
    {
        app(SettingService::class)->set(['provider' => 'tencent', 'tencent_js_key' => 'PAGE-KEY']);

        $response = $this->get('/cmspro-maps');

        $response->assertOk()
            ->assertSee('map.qq.com/api/gljs', false)
            ->assertSee('apps/cmspro.maps/js/cmspro-maps.js', false)
            ->assertSee('CmsproMaps.init', false);
        $response->assertDontSee('未配置地图密钥');
    }

    public function test_嵌入页可独立访问且不含后台框架资源(): void
    {
        $response = $this->get('/cmspro-maps/embed?ids=1');

        $response->assertOk()->assertSee('CmsproMaps.init', false);
        $response->assertDontSee('pear.css');
    }

    public function test_关闭嵌入开关时嵌入页返回404(): void
    {
        app(SettingService::class)->set(['allow_embed' => '0']);

        $this->get('/cmspro-maps/embed')->assertNotFound();
    }

    public function test_公开标注接口仅返回启用点位且不泄漏密钥(): void
    {
        MapMarker::create([
            'title' => '可见点位', 'lng' => 116.397428, 'lat' => 39.90923,
            'status' => 1, 'create_time' => now()->format('Y-m-d H:i:s'),
        ]);
        MapMarker::create([
            'title' => '禁用点位', 'lng' => 116.4, 'lat' => 39.91,
            'status' => 0, 'create_time' => now()->format('Y-m-d H:i:s'),
        ]);

        $res = $this->getJson('/api/cmspro/maps/markers');

        $res->assertOk()->assertJson(['code' => 0]);
        $this->assertCount(1, $res->json('data'));
        $this->assertSame('可见点位', $res->json('data.0.title'));
        $this->assertStringNotContainsString('PAGE-KEY', json_encode($res->json(), JSON_UNESCAPED_UNICODE));
    }

    public function test_公开地理编码接口未配置服务端密钥时返回明确错误码(): void
    {
        $res = $this->getJson('/api/cmspro/maps/geocode?address=' . urlencode('北京市海淀区'));

        $res->assertOk()->assertJson(['code' => 40002]);
    }

    public function test_公开地理编码接口拒绝非法厂商(): void
    {
        $res = $this->getJson('/api/cmspro/maps/geocode?address=' . urlencode('北京市') . '&provider=google');

        $res->assertOk()->assertJson(['code' => 40001]);
    }
}
