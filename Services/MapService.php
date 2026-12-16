<?php

namespace App\Apps\CmsproMaps\Services;

use App\Services\HookManager;
use Illuminate\Support\Facades\Log;

/**
 * 地图渲染服务（本应用对外扩展的核心入口）。
 *
 * 对外钩子点：
 * - cmspro.maps.config       Filter：覆盖 provider / center / zoom / height
 * - cmspro.maps.markers      Filter：注入或修改标注数组
 * - cmspro.maps.marker.info  Filter：定制单个标注的信息窗内容
 */
class MapService
{
    public function __construct(
        private SettingService $settings,
        private MarkerService $markers
    ) {
    }

    /** 当前默认厂商。 */
    public function provider(): string
    {
        $provider = (string) $this->settings->get('provider', MapProvider::TENCENT);

        return MapProvider::isValid($provider) ? $provider : MapProvider::TENCENT;
    }

    public function isConfigured(?string $provider = null): bool
    {
        return $this->settings->isConfigured($provider);
    }

    /**
     * 生成前端统一组件所需的完整配置。
     *
     * @param array<string,mixed> $options 支持 provider / ids / category / lng / lat / zoom / height / markers
     */
    public function renderConfig(array $options = []): array
    {
        $defaults = $this->settings->publicConfig();
        $config = [
            'provider'    => $options['provider'] ?? $this->provider(),
            'center'      => [
                'lng' => (float) ($options['lng'] ?? $defaults['default_lng']),
                'lat' => (float) ($options['lat'] ?? $defaults['default_lat']),
            ],
            'zoom'        => (int) ($options['zoom'] ?? $defaults['default_zoom']),
            'height'      => (string) ($options['height'] ?? '100%'),
            'embed'       => (bool) ($options['embed'] ?? false),
            'assetsUrl'   => asset('apps/cmspro.maps/'),
            'geocodeUrl'  => url('/api/cmspro/maps/geocode'),
            'regeocodeUrl'=> url('/api/cmspro/maps/regeocode'),
            'markersUrl'  => url('/api/cmspro/maps/markers'),
        ];

        $config = $this->filter('cmspro.maps.config', $config, $options);

        if (! MapProvider::isValid($config['provider'])) {
            $config['provider'] = MapProvider::TENCENT;
        }

        $provider = $config['provider'];
        $configured = $this->isConfigured($provider);
        $key = $configured ? $this->settings->frontendKey($provider) : '';

        $config['configured'] = $configured;
        $config['key'] = $key;
        $config['sdkUrl'] = $configured ? MapProvider::sdkUrl($provider, $key) : '';
        $config['securityConfig'] = $provider === MapProvider::AMAP
            ? MapProvider::securityConfig($provider, $this->settings->securityCode())
            : [];
        // 腾讯 Key 开启 WebServiceAPI 签名校验时，前端 Suggestion 检索需携带 SK（servicesk 参数）
        $config['serviceSk'] = $provider === MapProvider::TENCENT && $configured
            ? $this->settings->tencentServiceSk()
            : '';
        $config['coordinateSystem'] = MapProvider::coordinateSystem($provider);

        // 默认中心点以 GCJ-02 存储，输出前转换为目标厂商坐标系（百度为 BD-09）
        try {
            $config['center'] = CoordinateConverter::forProvider(
                (float) $config['center']['lng'],
                (float) $config['center']['lat'],
                $provider
            );
        } catch (\Throwable $e) {
            // 非法中心点时保留原值，由前端提示
        }

        // 调用方直接传入标注时优先使用；否则读取应用内点位并合并钩子注入
        $markers = $options['markers'] ?? $this->markers($options + ['provider' => $provider]);
        $config['markers'] = $markers;

        return $config;
    }

    /**
     * 取渲染用标注数组：数据库点位 + 钩子注入，统一转换为目标厂商坐标系。
     *
     * @return array<int,array<string,mixed>>
     */
    public function markers(array $filters = []): array
    {
        $provider = (string) ($filters['provider'] ?? $this->provider());
        if (! MapProvider::isValid($provider)) {
            $provider = MapProvider::TENCENT;
        }

        $rows = $this->markers->findEnabled($filters)->toArray();
        $rows = $this->filter('cmspro.maps.markers', $rows, $filters);

        $result = [];
        foreach ((array) $rows as $row) {
            $info = $this->normalizeInfo((array) $row);
            $info = $this->filter('cmspro.maps.marker.info', $info, $row);

            try {
                $point = CoordinateConverter::forProvider(
                    (float) ($info['lng'] ?? 0),
                    (float) ($info['lat'] ?? 0),
                    $provider
                );
            } catch (\Throwable $e) {
                continue; // 单个异常点位跳过，不影响整张地图渲染
            }

            $info['lng'] = $point['lng'];
            $info['lat'] = $point['lat'];
            $result[] = $info;
        }

        return $result;
    }

    /** 统一标注字段，避免把数据库内部字段直接暴露给前端。 */
    private function normalizeInfo(array $row): array
    {
        $fields = [
            'id', 'title', 'category', 'lng', 'lat', 'address', 'contact', 'phone',
            'image', 'summary', 'link_url', 'icon', 'color', 'extra', 'status', 'sort',
        ];

        $info = [];
        foreach ($fields as $field) {
            $info[$field] = $row[$field] ?? ($field === 'lng' || $field === 'lat' ? 0 : '');
        }
        $info['id'] = $info['id'] === '' ? uniqid('ext_', false) : $info['id'];

        return $info;
    }

    /** 安全触发 Filter 钩子：钩子链异常不阻断渲染。 */
    private function filter(string $hook, mixed $value, mixed ...$args): mixed
    {
        try {
            return app(HookManager::class)->applyFilter($hook, $value, ...$args);
        } catch (\Throwable $e) {
            Log::warning('地图应用：扩展钩子执行失败', ['hook' => $hook, 'error' => $e->getMessage()]);

            return $value;
        }
    }
}
