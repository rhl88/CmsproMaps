<?php

namespace App\Apps\CmsproMaps\Services;

use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

/**
 * 服务端 Web API 代理
 *
 * 仅向三家官方固定域名发起请求，参数由 MapProvider 白名单构造，
 * 服务端密钥不出现在响应中；未配置、超时、厂商业务错误均返回明确业务码。
 */
class GeocodeService
{
    public function __construct(private SettingService $settings)
    {
    }

    /** 正向地理编码：地址 → 坐标。 */
    public function geocode(string $address, string $region = '', ?string $provider = null): array
    {
        $address = trim($address);
        if ($address === '') {
            return ApiResponse::error(40001, '地址不能为空');
        }

        return $this->call('geocode', [
            'address' => $address,
            'region'  => trim($region),
        ], $provider);
    }

    /** 逆地理编码：坐标 → 结构化地址。 */
    public function regeocode(float $lng, float $lat, ?string $provider = null): array
    {
        try {
            CoordinateConverter::assertValid($lng, $lat);
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error(40001, '经纬度超出有效范围');
        }

        return $this->call('regeocode', ['lng' => $lng, 'lat' => $lat], $provider);
    }

    /** 统一调用流程：厂商校验 → 开关与密钥检查 → 白名单参数 → 官方端点 → 归一化响应。 */
    private function call(string $action, array $input, ?string $provider): array
    {
        $provider = $provider ?: (string) $this->settings->get('provider', MapProvider::TENCENT);
        if (! MapProvider::isValid($provider)) {
            return ApiResponse::error(40001, '不支持的地图厂商：' . $provider);
        }

        if ((string) $this->settings->get('server_api_enabled', '0') !== '1') {
            return ApiResponse::error(40002, '服务端地图接口未启用，请先在应用设置中开启并填写服务端密钥');
        }

        $key = $this->settings->serverKey($provider);
        if ($key === '') {
            return ApiResponse::error(40002, '未配置该厂商的服务端密钥，请在应用设置中填写');
        }

        $timeout = max(1, min(30, (int) $this->settings->get('http_timeout', '5')));
        $url = MapProvider::webApiUrl($provider, $action);
        $params = MapProvider::buildParams($provider, $action, $input, $key);

        try {
            $response = Http::timeout($timeout)->get($url, $params);
            $payload = $response->json();
            if (! is_array($payload)) {
                return ApiResponse::error(50201, '地图服务暂时不可用，请稍后重试');
            }

            $result = MapProvider::parse($provider, $action, $payload, $input);
        } catch (RuntimeException $e) {
            return ApiResponse::error(50202, '地图服务返回错误：' . $e->getMessage());
        } catch (\Throwable $e) {
            return ApiResponse::error(50201, '地图服务暂时不可用，请稍后重试');
        }

        // 原始响应仅供服务端调试，不下发前端，避免泄漏不必要的厂商字段
        unset($result['raw']);

        return ApiResponse::success($result);
    }
}
