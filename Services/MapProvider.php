<?php

namespace App\Apps\CmsproMaps\Services;

use InvalidArgumentException;
use RuntimeException;

/**
 * 合规地图厂商适配表
 *
 * 仅允许腾讯、高德、百度三家具备国内地图服务资质的厂商。
 * 所有 SDK / Web API 地址均为官方固定域名，密钥只由调用方参数传入，类中不预置任何密钥。
 */
class MapProvider
{
    public const TENCENT = 'tencent';
    public const AMAP = 'amap';
    public const BAIDU = 'baidu';

    /** 合规白名单。 */
    public static function all(): array
    {
        return [self::TENCENT, self::AMAP, self::BAIDU];
    }

    public static function isValid(string $provider): bool
    {
        return in_array($provider, self::all(), true);
    }

    public static function assertValid(string $provider): void
    {
        if (! self::isValid($provider)) {
            throw new InvalidArgumentException('不支持的地图厂商：' . $provider);
        }
    }

    /** 目标厂商所需坐标系。 */
    public static function coordinateSystem(string $provider): string
    {
        self::assertValid($provider);

        return $provider === self::BAIDU ? 'bd09' : 'gcj02';
    }

    /** 前端官方 JS SDK 地址（密钥由使用者在开放平台申请后传入）。 */
    public static function sdkUrl(string $provider, string $key): string
    {
        self::assertValid($provider);

        return match ($provider) {
            // 后台标注表单的地点搜索直接调用 TMap.service 前端检索，须显式加载 service 服务库
            self::TENCENT => 'https://map.qq.com/api/gljs?' . http_build_query(['v' => '1.exp', 'key' => $key, 'libraries' => 'service']),
            self::AMAP    => 'https://webapi.amap.com/maps?' . http_build_query(['v' => '2.0', 'key' => $key]),
            // 百度 GL v1.0 必须带 callback：带回调时官方引导脚本改用 appendChild 插入 SDK，
            // 不带回调则返回 document.write 引导脚本，动态加载会被浏览器忽略导致 BMapGL 不存在
            self::BAIDU   => 'https://api.map.baidu.com/api?' . http_build_query([
                'v' => '1.0', 'type' => 'webgl', 'ak' => $key,
                'callback' => '__cmsproMapsBaiduReady',
            ]),
        };
    }

    /**
     * 需要在 SDK 加载前注入的全局安全配置。
     * 高德 JS API 2.0 自 2021-12-02 起强制要求 securityJsCode。
     */
    public static function securityConfig(string $provider, string $securityCode): array
    {
        self::assertValid($provider);

        if ($provider !== self::AMAP || $securityCode === '') {
            return [];
        }

        return ['_AMapSecurityConfig' => ['securityJsCode' => $securityCode]];
    }

    /** 服务端 Web API 官方端点（固定域名，不接受外部传入 host）。 */
    public static function webApiUrl(string $provider, string $action): string
    {
        self::assertValid($provider);
        self::assertValidAction($action);

        return match ($provider) {
            self::TENCENT => 'https://apis.map.qq.com/ws/geocoder/v1/',
            self::AMAP    => $action === 'geocode'
                ? 'https://restapi.amap.com/v3/geocode/geo'
                : 'https://restapi.amap.com/v3/geocode/regeo',
            self::BAIDU   => $action === 'geocode'
                ? 'https://api.map.baidu.com/geocoding/v3/'
                : 'https://api.map.baidu.com/reverse_geocoding/v3/',
        };
    }

    /**
     * 构造 Web API 请求参数（严格白名单，防止参数注入与 SSRF）。
     *
     * @param array<string,mixed> $input 只取 address / region / lng / lat
     */
    public static function buildParams(string $provider, string $action, array $input, string $key): array
    {
        self::assertValid($provider);
        self::assertValidAction($action);

        $address = (string) ($input['address'] ?? '');
        $region = (string) ($input['region'] ?? '');
        $lng = (string) ($input['lng'] ?? '');
        $lat = (string) ($input['lat'] ?? '');

        return match ($provider) {
            self::TENCENT => $action === 'geocode'
                ? array_filter(['address' => $address, 'region' => $region, 'key' => $key], fn ($v) => $v !== '')
                : ['location' => $lat . ',' . $lng, 'key' => $key],
            self::AMAP => $action === 'geocode'
                ? ['address' => $address, 'output' => 'JSON', 'key' => $key]
                : ['location' => $lng . ',' . $lat, 'output' => 'JSON', 'extensions' => 'base', 'key' => $key],
            self::BAIDU => $action === 'geocode'
                ? ['address' => $address, 'output' => 'json', 'ret_coordtype' => 'gcj02ll', 'ak' => $key]
                : ['location' => $lat . ',' . $lng, 'coordtype' => 'gcj02ll', 'output' => 'json', 'ak' => $key],
        };
    }

    /**
     * 将三家响应解析为统一结构（坐标统一为 GCJ-02）。
     *
     * @return array{lng:float,lat:float,formatted_address:string,provider:string,action:string,raw:array}
     */
    public static function parse(string $provider, string $action, array $response, array $input = []): array
    {
        self::assertValid($provider);
        self::assertValidAction($action);

        $ok = $provider === self::AMAP
            ? (string) ($response['status'] ?? '') === '1'
            : (int) ($response['status'] ?? -1) === 0;

        if (! $ok) {
            $message = (string) ($response['message'] ?? $response['info'] ?? '地图服务返回错误');
            throw new RuntimeException($message);
        }

        $lng = (float) ($input['lng'] ?? 0);
        $lat = (float) ($input['lat'] ?? 0);
        $formatted = '';

        if ($provider === self::TENCENT) {
            $result = $response['result'] ?? [];
            $lng = (float) ($result['location']['lng'] ?? $lng);
            $lat = (float) ($result['location']['lat'] ?? $lat);
            $formatted = (string) ($result['address'] ?? '');
        } elseif ($provider === self::AMAP) {
            if ($action === 'geocode') {
                $first = $response['geocodes'][0] ?? [];
                $location = explode(',', (string) ($first['location'] ?? ''));
                $lng = (float) ($location[0] ?? $lng);
                $lat = (float) ($location[1] ?? $lat);
                $formatted = (string) ($first['formatted_address'] ?? '');
            } else {
                $formatted = (string) ($response['regeocode']['formatted_address'] ?? '');
            }
        } else {
            $result = $response['result'] ?? [];
            $formatted = (string) ($result['formatted_address'] ?? $result['address'] ?? '');
            if ($action === 'geocode') {
                // 正向请求已指定 ret_coordtype=gcj02ll，返回坐标即为 GCJ-02
                $lng = (float) ($result['location']['lng'] ?? $lng);
                $lat = (float) ($result['location']['lat'] ?? $lat);
            }
        }

        return [
            'lng'               => $lng,
            'lat'               => $lat,
            'formatted_address' => $formatted,
            'provider'          => $provider,
            'action'            => $action,
            'raw'               => $response,
        ];
    }

    private static function assertValidAction(string $action): void
    {
        if (! in_array($action, ['geocode', 'regeocode'], true)) {
            throw new InvalidArgumentException('不支持的地图接口动作：' . $action);
        }
    }
}
