<?php

namespace App\Apps\CmsproMaps\Services;

use App\Apps\CmsproMaps\ServiceProvider;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * 应用配置服务
 *
 * 敏感密钥按开发文档第八章「敏感数据加密存储规范」使用 Crypt 加密存储，
 * 并按值特征 eyJpdiI6 兼容系统配置页写入的历史明文值。
 */
class SettingService
{
    /** 设置接口允许写入的配置项白名单（与 manifest.json 的 config_groups 逐项对应）。 */
    public const ALLOWED_KEYS = [
        'provider', 'tencent_js_key', 'tencent_js_sk', 'amap_js_key', 'amap_security_code', 'baidu_js_ak',
        'default_lng', 'default_lat', 'default_zoom', 'access_path', 'allow_embed', 'user_enabled',
        'server_api_enabled', 'enable_hook_log', 'tencent_server_key', 'amap_server_key',
        'baidu_server_ak', 'http_timeout',
    ];

    /** 需要加密存储的配置项白名单（不含前缀的 name）。 */
    public const ENCRYPTED_CODES = [
        'tencent_js_key', 'tencent_js_sk', 'amap_js_key', 'amap_security_code', 'baidu_js_ak',
        'tencent_server_key', 'amap_server_key', 'baidu_server_ak',
    ];

    private const CACHE_PREFIX = 'cmspro_maps:config:';
    private const CACHE_TTL = 3600;

    /** 读取配置值（敏感项自动解密，数据库无记录时回退到 Config/maps.php）。 */
    public function get(string $key, mixed $default = null): mixed
    {
        $cacheKey = self::CACHE_PREFIX . $key;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($key, $default) {
            try {
                $value = ConfigItem::where('code', ServiceProvider::CONFIG_CODE_PREFIX . $key)->value('value');
                if ($value !== null && $value !== '') {
                    return $this->decryptIfNeeded($key, (string) $value);
                }
            } catch (\Throwable $e) {
                // 安装前 config_items 表可能不存在，降级到默认配置
            }

            return config(ServiceProvider::CONFIG_KEY . '.' . $key, $default);
        });
    }

    /**
     * 批量保存配置项。
     *
     * 只接受 Config/maps.php 声明过的键，避免写入任意 code；
     * 敏感项使用 Crypt::encryptString 加密，其余保持明文。
     */
    public function set(array $values): void
    {
        $groupMap = $this->resolveConfigGroupMap();
        $changed = [];
        $previousUserEnabled = $this->userEnabled();

        foreach ($values as $key => $value) {
            if (! in_array($key, self::ALLOWED_KEYS, true)) {
                continue;
            }

            $code = ServiceProvider::CONFIG_CODE_PREFIX . $key;
            $plain = is_scalar($value) ? (string) $value : '';
            $stored = in_array($key, self::ENCRYPTED_CODES, true) && $plain !== ''
                ? Crypt::encryptString($plain)
                : $plain;

            $existing = ConfigItem::where('code', $code)->first();
            if ($existing) {
                $existing->update(['value' => $stored]);
            } else {
                // 新建配置项必须归到 manifest 声明的分组，避免触发 group_code 唯一键冲突
                ConfigItem::create([
                    'code'     => $code,
                    'group_id' => $groupMap[$key] ?? 0,
                    'name'     => $key,
                    'type'     => in_array($key, self::ENCRYPTED_CODES, true) ? 'password' : 'text',
                    'value'    => $stored,
                    'tips'     => '',
                    'sort'     => 0,
                    'status'   => 1,
                ]);
            }

            $changed[] = $key;
        }

        $this->forget($changed);

        // 用户端开关变化时同步本应用的 user 菜单状态（1 启用显示，0 禁用隐藏）
        if (in_array('user_enabled', $changed, true) && $previousUserEnabled !== $this->userEnabled()) {
            $this->syncUserMenus($this->userEnabled());
        }
    }

    /** 用户端（「我的地图 / 我的点位」）是否开启，默认开启。 */
    public function userEnabled(): bool
    {
        return (string) $this->get('user_enabled', '1') === '1';
    }

    /** 同步本应用用户端菜单状态：开启置为启用，关闭置为禁用。 */
    private function syncUserMenus(bool $enabled): void
    {
        try {
            \Illuminate\Support\Facades\DB::table('admin_menus')
                ->where('app_id', ServiceProvider::APP_ID)
                ->where('terminal_type', 'user')
                ->update(['status' => $enabled ? 1 : 0]);
        } catch (\Throwable $e) {
            // 安装前数据表可能不存在，忽略即可
        }
    }

    /** 清除配置缓存，使保存后即时生效。 */
    public function forget(array $keys): void
    {
        foreach ($keys as $key) {
            Cache::forget(self::CACHE_PREFIX . $key);
        }
    }

    /**
     * 以 manifest.json 为唯一基准解析「配置项 name → config_groups.id」。
     *
     * 早期实现把所有新建配置项都写到第一个配置组，server 组配置缺失重建时会脱离
     * manifest 声明，升级时可能触发 config_items_group_code_unique 冲突。
     */
    private function resolveConfigGroupMap(): array
    {
        $manifestPath = __DIR__ . '/../manifest.json';
        if (! file_exists($manifestPath)) {
            return [];
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $map = [];

        foreach (($manifest['config_groups'] ?? []) as $group) {
            $groupId = (int) (ConfigGroup::where(
                'code',
                ServiceProvider::CONFIG_CODE_PREFIX . ($group['name'] ?? '')
            )->value('id') ?? 0);

            foreach (($group['items'] ?? []) as $item) {
                $map[(string) ($item['name'] ?? '')] = $groupId;
            }
        }

        return $map;
    }

    /** 判断指定（或当前默认）厂商的前端密钥是否已配置。 */
    public function isConfigured(?string $provider = null): bool
    {
        $provider = $provider ?? (string) $this->get('provider', 'tencent');
        if (! MapProvider::isValid($provider)) {
            return false;
        }

        return $this->frontendKey($provider) !== '';
    }

    /** 前端 JS SDK 密钥（按厂商取对应配置项）。 */
    public function frontendKey(string $provider): string
    {
        return (string) $this->get(match ($provider) {
            MapProvider::TENCENT => 'tencent_js_key',
            MapProvider::AMAP    => 'amap_js_key',
            MapProvider::BAIDU   => 'baidu_js_ak',
            default              => '',
        }, '');
    }

    /**
     * 腾讯地图 WebServiceAPI 签名密钥（SK）。
     * 腾讯 Key 开启「签名校验」时，前端 JS SDK 的 Suggestion 检索需通过 servicesk 参数携带。
     */
    public function tencentServiceSk(): string
    {
        return (string) $this->get('tencent_js_sk', '');
    }

    /** 高德 JS API 2.0 安全密钥。 */
    public function securityCode(): string
    {
        return (string) $this->get('amap_security_code', '');
    }

    /** 服务端 Web API 密钥（不输出到前端）。 */
    public function serverKey(string $provider): string
    {
        return (string) $this->get(match ($provider) {
            MapProvider::TENCENT => 'tencent_server_key',
            MapProvider::AMAP    => 'amap_server_key',
            MapProvider::BAIDU   => 'baidu_server_ak',
            default              => '',
        }, '');
    }

    /** 输出给前端的公开配置（服务端密钥绝不进入此数组）。 */
    public function publicConfig(): array
    {
        return [
            'provider'           => (string) $this->get('provider', 'tencent'),
            'default_lng'        => (float) $this->get('default_lng', '116.397428'),
            'default_lat'        => (float) $this->get('default_lat', '39.90923'),
            'default_zoom'       => (int) $this->get('default_zoom', '12'),
            'allow_embed'        => (string) $this->get('allow_embed', '1'),
            'server_api_enabled' => (string) $this->get('server_api_enabled', '0'),
            'access_path'        => (string) $this->get('access_path', 'cmspro-maps'),
        ];
    }

    /** 按白名单与密文特征解密，非白名单或明文原样返回。 */
    private function decryptIfNeeded(string $key, string $value): string
    {
        if (! in_array($key, self::ENCRYPTED_CODES, true) || ! str_starts_with($value, 'eyJpdiI6')) {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable $e) {
            // APP_KEY 变更或旧数据时避免抛异常，原样返回
            return $value;
        }
    }
}
