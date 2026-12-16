<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Services\SettingService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 设置页「地图厂商」Tab：只显示当前默认厂商的密钥表单。
 *
 * 三家密钥表单都留在 DOM 中（隐藏面板仍随表单提交，已填密钥不丢），
 * 由后端首屏标注 .is-active、前端切换下拉时用 class 切换显示。
 */
class SettingProviderPanelTest extends CmsproMapsTestCase
{
    /** 取某个厂商面板的 class 字符串（如 "provider-panel is-active"）。 */
    protected function panelClass(string $html, string $provider): string
    {
        $pattern = '/class="(provider-panel[^"]*)"\s+data-provider="' . preg_quote($provider, '/') . '"/';
        $this->assertSame(1, preg_match($pattern, $html, $m), '未找到厂商面板：' . $provider);

        return $m[1];
    }

    /** 未配置默认厂商时回退腾讯，只有腾讯面板带 is-active。 */
    public function test_未配置默认厂商时只显示腾讯表单(): void
    {
        $this->actingAdmin();

        $html = $this->get('/admin/cmspro/maps/settings')->assertOk()->getContent();

        $this->assertStringContainsString('is-active', $this->panelClass($html, 'tencent'));
        $this->assertStringNotContainsString('is-active', $this->panelClass($html, 'amap'));
        $this->assertStringNotContainsString('is-active', $this->panelClass($html, 'baidu'));
    }

    /** 默认厂商为高德时只有高德面板带 is-active。 */
    public function test_默认厂商为高德时只显示高德表单(): void
    {
        $this->actingAdmin();
        app(SettingService::class)->set(['provider' => 'amap']);

        $html = $this->get('/admin/cmspro/maps/settings')->assertOk()->getContent();

        $this->assertStringNotContainsString('is-active', $this->panelClass($html, 'tencent'));
        $this->assertStringContainsString('is-active', $this->panelClass($html, 'amap'));
        $this->assertStringNotContainsString('is-active', $this->panelClass($html, 'baidu'));
    }

    /** 默认厂商为百度时只有百度面板带 is-active。 */
    public function test_默认厂商为百度时只显示百度表单(): void
    {
        $this->actingAdmin();
        app(SettingService::class)->set(['provider' => 'baidu']);

        $html = $this->get('/admin/cmspro/maps/settings')->assertOk()->getContent();

        $this->assertStringNotContainsString('is-active', $this->panelClass($html, 'tencent'));
        $this->assertStringNotContainsString('is-active', $this->panelClass($html, 'amap'));
        $this->assertStringContainsString('is-active', $this->panelClass($html, 'baidu'));
    }

    /** 隐藏的厂商表单仍在 DOM 内，切换厂商保存不会丢掉其他厂商已填的密钥。 */
    public function test_其他厂商密钥输入框仍保留在页面中(): void
    {
        $this->actingAdmin();
        app(SettingService::class)->set(['provider' => 'amap', 'tencent_js_key' => 'TENCENT-KEY', 'baidu_js_ak' => 'BAIDU-AK']);

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('name="tencent_js_key"', false)
            ->assertSee('value="TENCENT-KEY"', false)
            ->assertSee('name="baidu_js_ak"', false)
            ->assertSee('value="BAIDU-AK"', false);
    }

    /** 下拉切换事件与首屏激活脚本已绑定。 */
    public function test_厂商下拉绑定切换脚本(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('lay-filter="provider"', false)
            ->assertSee("form.on('select(provider)'", false)
            ->assertSee('switchProvider("tencent")', false)
            // 隐藏规则：非激活面板不显示
            ->assertSee('.provider-panel { display: none; }', false)
            ->assertSee('.provider-panel.is-active { display: block; }', false);
    }
}