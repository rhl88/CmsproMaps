<?php

namespace App\Apps\CmsproMaps\Tests\Unit;

use App\Apps\CmsproMaps\Services\GeocodeService;
use App\Apps\CmsproMaps\Services\SettingService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use Illuminate\Support\Facades\Http;

/**
 * 服务端 Web API 代理单元测试：未配置提示、参数白名单、超时降级。
 */
class GeocodeServiceTest extends CmsproMapsTestCase
{
    public function test_未配置服务端密钥时不发起外部请求并给出友好提示(): void
    {
        Http::fake();
        app(SettingService::class)->set([
            'server_api_enabled' => '1',
            'tencent_server_key' => '',
        ]);

        $result = app(GeocodeService::class)->geocode('北京市海淀区中关村', '');

        $this->assertSame(40002, $result['code']);
        $this->assertStringContainsString('未配置', $result['message']);
        Http::assertNothingSent();
    }

    public function test_服务端开关关闭时拒绝代理请求(): void
    {
        Http::fake();
        app(SettingService::class)->set([
            'server_api_enabled'  => '0',
            'tencent_server_key'  => 'SERVER-KEY',
        ]);

        $result = app(GeocodeService::class)->geocode('北京市海淀区中关村', '');

        $this->assertSame(40002, $result['code']);
        Http::assertNothingSent();
    }

    public function test_地理编码成功返回统一结构(): void
    {
        Http::fake([
            'https://apis.map.qq.com/*' => Http::response([
                'status'  => 0,
                'result'  => ['location' => ['lng' => 116.3, 'lat' => 39.9], 'address' => '北京市海淀区中关村'],
            ], 200),
        ]);
        app(SettingService::class)->set([
            'server_api_enabled' => '1',
            'tencent_server_key' => 'SERVER-KEY',
        ]);

        $result = app(GeocodeService::class)->geocode('北京市海淀区中关村', '北京', 'tencent');

        $this->assertSame(0, $result['code']);
        $this->assertSame(116.3, $result['data']['lng']);
        $this->assertSame('北京市海淀区中关村', $result['data']['formatted_address']);
    }

    public function test_请求参数仅限白名单且不回显服务端密钥(): void
    {
        Http::fake([
            'https://restapi.amap.com/*' => Http::response([
                'status'   => '1',
                'geocodes' => [['location' => '116.3,39.9', 'formatted_address' => '北京市海淀区']],
            ], 200),
        ]);
        app(SettingService::class)->set([
            'server_api_enabled' => '1',
            'amap_server_key'    => 'SERVER-KEY',
        ]);

        $result = app(GeocodeService::class)->geocode('北京市海淀区', '', 'amap');

        $this->assertSame(0, $result['code']);
        Http::assertSent(function ($request) {
            $this->assertStringContainsString('key=SERVER-KEY', $request->url());
            $this->assertStringNotContainsString('ssrf', $request->url());
            return true;
        });
        $this->assertStringNotContainsString('SERVER-KEY', json_encode($result['data'], JSON_UNESCAPED_UNICODE));
    }

    public function test_逆地理编码按官方坐标顺序发起请求(): void
    {
        Http::fake([
            'https://restapi.amap.com/*' => Http::response([
                'status'    => '1',
                'regeocode' => ['formatted_address' => '北京市海淀区中关村'],
            ], 200),
        ]);
        app(SettingService::class)->set([
            'server_api_enabled' => '1',
            'amap_server_key'    => 'SERVER-KEY',
        ]);

        $result = app(GeocodeService::class)->regeocode(116.397428, 39.90923, 'amap');

        $this->assertSame(0, $result['code']);
        $this->assertSame('北京市海淀区中关村', $result['data']['formatted_address']);
        Http::assertSent(function ($request) {
            $this->assertStringContainsString('116.397428,39.90923', urldecode($request->url()));
            return true;
        });
    }

    public function test_非法厂商被拒绝(): void
    {
        $result = app(GeocodeService::class)->geocode('北京市', '', 'google');

        $this->assertSame(40001, $result['code']);
    }

    public function test_越界坐标被拒绝(): void
    {
        $result = app(GeocodeService::class)->regeocode(200.0, 39.9);

        $this->assertSame(40001, $result['code']);
    }

    public function test_外部服务异常时降级为明确错误码(): void
    {
        Http::fake([
            'https://apis.map.qq.com/*' => Http::failedConnection('连接超时'),
        ]);
        app(SettingService::class)->set([
            'server_api_enabled' => '1',
            'tencent_server_key' => 'SERVER-KEY',
        ]);

        $result = app(GeocodeService::class)->geocode('北京市', '');

        $this->assertSame(50201, $result['code']);
        $this->assertStringContainsString('暂时不可用', $result['message']);
    }

    public function test_厂商返回业务错误时透传为明确错误码(): void
    {
        Http::fake([
            'https://apis.map.qq.com/*' => Http::response(['status' => 311, 'message' => 'key格式错误'], 200),
        ]);
        app(SettingService::class)->set([
            'server_api_enabled' => '1',
            'tencent_server_key' => 'BAD-KEY',
        ]);

        $result = app(GeocodeService::class)->geocode('北京市', '');

        $this->assertSame(50202, $result['code']);
    }
}
