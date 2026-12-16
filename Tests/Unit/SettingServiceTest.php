<?php

namespace App\Apps\CmsproMaps\Tests\Unit;

use App\Apps\CmsproMaps\Services\SettingService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Crypt;

/**
 * 配置服务单元测试：敏感密钥加密存储、明文兼容、未配置判定。
 */
class SettingServiceTest extends CmsproMapsTestCase
{
    public function test_敏感密钥写入数据库时加密(): void
    {
        app(SettingService::class)->set(['tencent_js_key' => 'MY-TENCENT-KEY']);

        $stored = ConfigItem::where('code', 'app_cmspro_maps_tencent_js_key')->value('value');
        $this->assertStringStartsWith('eyJpdiI6', (string) $stored);
        $this->assertSame('MY-TENCENT-KEY', Crypt::decryptString((string) $stored));
    }

    public function test_读取时自动解密敏感密钥(): void
    {
        $service = app(SettingService::class);
        $service->set(['amap_js_key' => 'MY-AMAP-KEY', 'amap_security_code' => 'MY-SEC-CODE']);

        $fresh = app(SettingService::class);
        $this->assertSame('MY-AMAP-KEY', $fresh->get('amap_js_key'));
        $this->assertSame('MY-SEC-CODE', $fresh->get('amap_security_code'));
    }

    public function test_非敏感配置项保持明文(): void
    {
        app(SettingService::class)->set(['provider' => 'baidu', 'default_zoom' => '14']);

        $this->assertSame('baidu', ConfigItem::where('code', 'app_cmspro_maps_provider')->value('value'));
        $this->assertSame('14', app(SettingService::class)->get('default_zoom'));
    }

    public function test_兼容系统配置页写入的历史明文值(): void
    {
        $this->setConfig('baidu_js_ak', 'PLAIN-TEXT-AK');

        $this->assertSame('PLAIN-TEXT-AK', app(SettingService::class)->get('baidu_js_ak'));
    }

    public function test_配置缓存清除后立即生效(): void
    {
        $service = app(SettingService::class);
        $this->setConfig('provider', 'tencent');
        $this->assertSame('tencent', $service->get('provider'));

        $service->set(['provider' => 'amap']);
        $this->assertSame('amap', $service->get('provider'));
    }

    public function test_未配置密钥时判定为未就绪(): void
    {
        $service = app(SettingService::class);
        $service->set(['tencent_js_key' => '', 'amap_js_key' => '', 'baidu_js_ak' => '']);

        $this->assertFalse($service->isConfigured());
        $this->assertFalse($service->isConfigured('tencent'));
    }

    public function test_腾讯签名密钥加密存储并可读取(): void
    {
        $service = app(SettingService::class);
        $service->set(['tencent_js_sk' => 'MY-TENCENT-SK']);

        $stored = ConfigItem::where('code', 'app_cmspro_maps_tencent_js_sk')->value('value');
        $this->assertStringStartsWith('eyJpdiI6', (string) $stored, '腾讯 SK 必须加密存储');
        $this->assertSame('MY-TENCENT-SK', app(SettingService::class)->get('tencent_js_sk'));
        $this->assertSame('MY-TENCENT-SK', app(SettingService::class)->tencentServiceSk());
    }

    public function test_配置对应厂商密钥后判定为就绪(): void
    {
        $service = app(SettingService::class);
        $service->set(['tencent_js_key' => 'MY-TENCENT-KEY']);

        $this->assertTrue($service->isConfigured());
        $this->assertTrue($service->isConfigured('tencent'));
        $this->assertFalse($service->isConfigured('baidu'));
        $this->assertSame('MY-TENCENT-KEY', $service->frontendKey('tencent'));
    }
}
