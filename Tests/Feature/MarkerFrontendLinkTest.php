<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Services\SettingService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 后台标注列表「标注名称 → 前台单点位页」链接回归测试。
 *
 * 前台路径前缀由设置页 access_path 决定，禁止在前端硬编码 /cmspro-maps。
 */
class MarkerFrontendLinkTest extends CmsproMapsTestCase
{
    /** 页面注入的前台基础路径取自配置，默认 cmspro-maps。 */
    public function test_默认前台路径前缀注入到列表页(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers')
            ->assertOk()
            ->assertSee('var FRONT_BASE = "/cmspro-maps";', false);
    }

    /** 修改设置页「前台路径前缀」后，列表页注入值随之变化。 */
    public function test_自定义前台路径前缀注入到列表页(): void
    {
        $this->actingAdmin();
        app(SettingService::class)->set(['access_path' => 'my-map']);

        $this->get('/admin/cmspro/maps/markers')
            ->assertOk()
            ->assertSee('var FRONT_BASE = "/my-map";', false)
            ->assertDontSee('var FRONT_BASE = "/cmspro-maps";', false);
    }

    /** 标注名称渲染为新标签页链接，URL 按「前缀 / ID」拼装。 */
    public function test_标注名称渲染为新标签页链接(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers')
            ->assertOk()
            ->assertSee("FRONT_BASE + '/' + encodeURIComponent(d.id)", false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false);
    }

    /** 名称与 URL 拼进 HTML 前必须转义，避免用户输入的标注名造成 XSS。 */
    public function test_标注名称与链接经HTML转义(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers')
            ->assertOk()
            ->assertSee('escapeHtml(d.title)', false)
            ->assertSee('escapeHtml(url)', false);
    }

    /** 服务端 URL 辅助函数按配置前缀生成单点位地址。 */
    public function test_单点位URL按配置前缀生成(): void
    {
        app(SettingService::class)->set(['access_path' => 'my-map']);

        $this->assertSame('/my-map/123', cmspro_maps_url('123'));
        $this->assertSame('/my-map', cmspro_maps_url(''));
    }
}
