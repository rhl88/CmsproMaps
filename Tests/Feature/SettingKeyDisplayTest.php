<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Services\SettingService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use App\Models\ConfigItem;

/**
 * 密钥明文回显回归测试。
 *
 * 开发文档 12A.5 要求凭据字段用 value 直接明文回显，第八章要求敏感凭据加密存储。
 * 本组用例覆盖「存储加密 + 显示明文 + 清空即删除 + 覆盖保存 + HTML 转义」。
 */
class SettingKeyDisplayTest extends CmsproMapsTestCase
{
    /** 已配置的前端密钥以文本框明文回显，落库仍为 Crypt 密文。 */
    public function test_已配置的前端密钥以文本框明文回显(): void
    {
        $this->actingAdmin();
        app(SettingService::class)->set(['tencent_js_key' => 'TENCENT-PLAIN-KEY']);

        $res = $this->get('/admin/cmspro/maps/settings')->assertOk();

        $res->assertSee('type="text" name="tencent_js_key"', false)
            ->assertSee('value="TENCENT-PLAIN-KEY"', false)
            ->assertDontSee('type="password"', false);

        $stored = ConfigItem::where('code', 'app_cmspro_maps_tencent_js_key')->value('value');
        $this->assertStringStartsWith('eyJpdiI6', (string) $stored);
    }

    /** 服务端 Web API 密钥与前端密钥一致，同样明文回显。 */
    public function test_已配置的服务端密钥同样明文回显(): void
    {
        $this->actingAdmin();
        app(SettingService::class)->set(['amap_server_key' => 'AMAP-SERVER-KEY']);

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('type="text" name="amap_server_key"', false)
            ->assertSee('value="AMAP-SERVER-KEY"', false);
    }

    /** 未配置时文本框为空值，不得用占位符隐藏已存值。 */
    public function test_未配置密钥时文本框为空且提示未配置(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('type="text" name="baidu_js_ak"', false)
            ->assertSee('value=""', false)
            ->assertSee('未配置', false)
            ->assertDontSee('type="password"', false);
    }

    /** 明文回显后清空并保存 = 删除该密钥，页面回到「未配置」。 */
    public function test_清空密钥保存后密钥被删除(): void
    {
        $this->actingAdmin();
        app(SettingService::class)->set(['tencent_js_key' => 'OLD-KEY']);

        $this->putJson('/admin/cmspro/maps/api/settings', [
            'provider'       => 'tencent',
            'tencent_js_key' => '',
        ])->assertOk()->assertJson(['code' => 0]);

        $this->assertSame('', (string) app(SettingService::class)->get('tencent_js_key'));
        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('未配置', false)
            ->assertDontSee('OLD-KEY', false);
    }

    /** 直接在文本框覆盖新值即可替换旧密钥。 */
    public function test_覆盖保存新密钥后页面回显新值(): void
    {
        $this->actingAdmin();
        app(SettingService::class)->set(['baidu_js_ak' => 'OLD-AK']);

        $this->putJson('/admin/cmspro/maps/api/settings', [
            'provider'    => 'baidu',
            'baidu_js_ak' => 'NEW-AK',
        ])->assertOk()->assertJson(['code' => 0]);

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('value="NEW-AK"', false)
            ->assertDontSee('OLD-AK', false);
    }

    /** 明文回显必须经 Blade 转义，避免密钥内的特殊字符破坏页面结构。 */
    public function test_含HTML特殊字符的密钥被转义输出(): void
    {
        $this->actingAdmin();
        app(SettingService::class)->set(['tencent_js_key' => 'KEY"&<script>']);

        $res = $this->get('/admin/cmspro/maps/settings')->assertOk();

        $res->assertDontSee('KEY"&<script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    /** 页面文案与新的清空语义一致，不再提示「留空表示保留」。 */
    public function test_设置页不再提示留空保留密钥(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertDontSee('留空表示保留', false);
    }
}
