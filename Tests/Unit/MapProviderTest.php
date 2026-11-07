<?php

namespace App\Apps\CmsproMaps\Tests\Unit;

use App\Apps\CmsproMaps\Services\MapProvider;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use InvalidArgumentException;

/**
 * 厂商适配单元测试：合规白名单、官方域名、SDK 地址与参数构造。
 */
class MapProviderTest extends CmsproMapsTestCase
{
    public function test_仅允许三家合规地图厂商(): void
    {
        $this->assertSame(['tencent', 'amap', 'baidu'], MapProvider::all());
        $this->assertTrue(MapProvider::isValid('tencent'));
        $this->assertFalse(MapProvider::isValid('google'));
        $this->assertFalse(MapProvider::isValid('openstreetmap'));
    }

    public function test_SDK地址均来自官方域名且密钥仅由参数传入(): void
    {
        $key = 'UNIT-TEST-PLACEHOLDER';

        $this->assertStringStartsWith('https://map.qq.com/api/gljs?', MapProvider::sdkUrl('tencent', $key));
        $this->assertStringStartsWith('https://webapi.amap.com/maps?', MapProvider::sdkUrl('amap', $key));
        $this->assertStringStartsWith('https://api.map.baidu.com/api?', MapProvider::sdkUrl('baidu', $key));

        foreach (MapProvider::all() as $provider) {
            $this->assertStringContainsString($key, MapProvider::sdkUrl($provider, $key));
        }
    }

    public function test_百度SDK地址带官方异步加载回调(): void
    {
        $url = MapProvider::sdkUrl('baidu', 'UNIT-TEST-PLACEHOLDER');

        $this->assertStringStartsWith('https://api.map.baidu.com/api?', $url);
        $this->assertStringContainsString('type=webgl', $url);
        $this->assertStringEndsWith('callback=__cmsproMapsBaiduReady', $url);
    }

    public function test_代码内不预置任何可用密钥(): void
    {
        // 未传入密钥时，SDK 地址中不得出现任何密钥值（由应用层负责提示用户配置）
        foreach (MapProvider::all() as $provider) {
            $url = MapProvider::sdkUrl($provider, '');
            $this->assertStringNotContainsString('key=YOUR', $url);
            $this->assertStringNotContainsString('ak=YOUR', $url);
        }
    }

    public function test_高德需要单独传入安全密钥配置(): void
    {
        $config = MapProvider::securityConfig('amap', 'SEC-CODE');
        $this->assertSame(['securityJsCode' => 'SEC-CODE'], $config['_AMapSecurityConfig']);

        $this->assertSame([], MapProvider::securityConfig('tencent', 'SEC-CODE'));
        $this->assertSame([], MapProvider::securityConfig('baidu', 'SEC-CODE'));
    }

    public function test_WebAPI端点均为官方固定域名(): void
    {
        foreach (MapProvider::all() as $provider) {
            foreach (['geocode', 'regeocode'] as $action) {
                $url = MapProvider::webApiUrl($provider, $action);
                $this->assertMatchesRegularExpression(
                    '#^https://(apis\.map\.qq\.com|restapi\.amap\.com|api\.map\.baidu\.com)/#',
                    $url
                );
            }
        }
    }

    public function test_地理编码参数按厂商区分坐标顺序(): void
    {
        $tencent = MapProvider::buildParams('tencent', 'regeocode', ['lng' => 116.397428, 'lat' => 39.90923], 'K');
        $this->assertSame('39.90923,116.397428', $tencent['location']);

        $amap = MapProvider::buildParams('amap', 'regeocode', ['lng' => 116.397428, 'lat' => 39.90923], 'K');
        $this->assertSame('116.397428,39.90923', $amap['location']);

        $baidu = MapProvider::buildParams('baidu', 'regeocode', ['lng' => 116.397428, 'lat' => 39.90923], 'K');
        $this->assertSame('39.90923,116.397428', $baidu['location']);
        $this->assertSame('gcj02ll', $baidu['coordtype']);
    }

    public function test_参数构造只接受白名单字段(): void
    {
        $params = MapProvider::buildParams('amap', 'geocode', [
            'address'   => '北京市海淀区中关村',
            'evil'      => 'injected=1',
            'key'       => 'OVERRIDE',
            'ssrf_host' => 'http://127.0.0.1',
        ], 'REAL-KEY');

        $this->assertSame('REAL-KEY', $params['key']);
        $this->assertArrayNotHasKey('evil', $params);
        $this->assertArrayNotHasKey('ssrf_host', $params);
        $this->assertSame('北京市海淀区中关村', $params['address']);
    }

    public function test_解析三家响应为统一结构(): void
    {
        $tencent = MapProvider::parse('tencent', 'geocode', [
            'status'  => 0,
            'result'  => ['location' => ['lng' => 116.3, 'lat' => 39.9], 'address' => '北京市海淀区'],
        ]);
        $this->assertSame(116.3, $tencent['lng']);
        $this->assertSame('北京市海淀区', $tencent['formatted_address']);

        $amap = MapProvider::parse('amap', 'geocode', [
            'status'    => '1',
            'geocodes'  => [['location' => '116.3,39.9', 'formatted_address' => '北京市海淀区']],
        ]);
        $this->assertSame(39.9, $amap['lat']);

        $baidu = MapProvider::parse('baidu', 'geocode', [
            'status' => 0,
            'result' => ['location' => ['lng' => 116.3, 'lat' => 39.9], 'formatted_address' => '北京市海淀区'],
        ]);
        $this->assertSame(116.3, $baidu['lng']);
    }

    public function test_非法厂商被拒绝(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MapProvider::assertValid('google');
    }

    public function test_非法动作被拒绝(): void
    {
        $this->expectException(InvalidArgumentException::class);
        MapProvider::webApiUrl('tencent', 'delete_all');
    }
}
