<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 全量页面渲染测试：确保所有 Blade 模板可编译、三终端页面均可访问。
 */
class ViewRenderTest extends CmsproMapsTestCase
{
    public function test_后台新增表单页可访问(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('标注名称')
            ->assertSee('CmsproMaps.pick', false);
    }

    public function test_后台编辑表单页可访问(): void
    {
        $this->actingAdmin();
        $marker = MapMarker::create([
            'title' => '表单页点位', 'lng' => 116.397428, 'lat' => 39.90923, 'status' => 1,
        ]);

        $this->get('/admin/cmspro/maps/markers/' . $marker->id . '/edit')
            ->assertOk()
            ->assertSee('标注名称');
    }

    public function test_后台地图预览页可访问(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/preview')
            ->assertOk()
            ->assertSee('CmsproMaps.init', false);
    }

    public function test_后台设置页可访问且提示自行申请密钥(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('腾讯 JS Key')
            ->assertSee('高德安全密钥')
            ->assertSee('未配置');
    }

    public function test_用户端点位页面可访问(): void
    {
        $this->actingUser();

        $this->get('/user/cmspro/maps/markers')
            ->assertOk()
            ->assertSee('我的点位');
    }

    public function test_前台单点位页面可访问(): void
    {
        $marker = MapMarker::create([
            'title' => '单点位', 'lng' => 116.397428, 'lat' => 39.90923, 'status' => 1,
        ]);

        $this->get('/cmspro-maps/' . $marker->id)
            ->assertOk()
            ->assertSee('CmsproMaps.init', false);
    }

    public function test_嵌入关闭提示页返回404状态与说明(): void
    {
        app(\App\Apps\CmsproMaps\Services\SettingService::class)->set(['allow_embed' => '0']);

        $this->get('/cmspro-maps/embed')
            ->assertNotFound()
            ->assertSee('嵌入功能未启用');
    }
}
