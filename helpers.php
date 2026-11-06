<?php

/**
 * 地图应用 · 应用级辅助函数
 *
 * 由 ServiceProvider::register() 通过 require_once 加载。
 * 所有函数用 function_exists 包裹，函数名带 cmspro_maps_ 前缀避免冲突。
 */

use App\Apps\CmsproMaps\Services\SettingService;
use Illuminate\Support\Facades\DB;

if (! function_exists('cmspro_maps_config')) {
    /**
     * 读取应用配置值（敏感密钥会在 SettingService 内自动解密）。
     *
     * @param string $key     配置键名（不含前缀），如 provider
     * @param mixed  $default 兜底默认值
     */
    function cmspro_maps_config(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}

if (! function_exists('cmspro_maps_forget_config_cache')) {
    /** 清除应用配置缓存（设置页保存后调用）。 */
    function cmspro_maps_forget_config_cache(array $keys): void
    {
        app(SettingService::class)->forget($keys);
    }
}

if (! function_exists('cmspro_maps_url')) {
    /** 生成前台独立展示页 URL。 */
    function cmspro_maps_url(string $path = ''): string
    {
        $prefix = trim((string) cmspro_maps_config('access_path', 'cmspro-maps'), '/');
        $path = ltrim($path, '/');

        if ($prefix === '') {
            return '/' . $path;
        }

        return '/' . $prefix . ($path === '' ? '' : '/' . $path);
    }
}

if (! function_exists('cmspro_maps_embed_url')) {
    /**
     * 生成 iframe 嵌入页 URL。
     *
     * @param array<string,string|int> $params 支持 provider / ids / category / lng / lat / zoom
     */
    function cmspro_maps_embed_url(array $params = []): string
    {
        $url = cmspro_maps_url('embed');

        return $params === [] ? $url : $url . '?' . http_build_query($params);
    }
}

if (! function_exists('cmspro_maps_render')) {
    /**
     * 在任意应用的 Blade 中一行输出地图容器与初始化脚本。
     *
     * @param array<string,mixed> $options 支持 height / provider / ids / category / lng / lat / zoom / markers
     * @return string HTML 片段
     */
    function cmspro_maps_render(array $options = []): string
    {
        return view('cmspro.maps::Components.map', ['options' => $options])->render();
    }
}

if (! function_exists('cmspro_maps_app_enabled')) {
    /** 判断某个应用是否已安装启用（弱依赖场景）。 */
    function cmspro_maps_app_enabled(string $appId): bool
    {
        try {
            $parts = explode('.', $appId);
            $dirName = implode('', array_map(fn ($p) => ucfirst(strtolower($p)), $parts));
            if (! class_exists('App\\Apps\\' . $dirName . '\\ServiceProvider')) {
                return false;
            }

            return DB::table('apps')->where('app_id', $appId)->where('status', 1)->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
