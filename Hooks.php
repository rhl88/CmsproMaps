<?php

namespace App\Apps\CmsproMaps;

use App\Services\HookManager;
use Illuminate\Support\Facades\Log;

/**
 * 地图应用 · 钩子注册
 *
 * 本应用对外提供的自定义钩子点由服务层触发：
 * - cmspro.maps.config        Filter：覆盖渲染配置（provider / center / zoom 等）
 * - cmspro.maps.markers       Filter：注入或修改标注数组
 * - cmspro.maps.marker.info   Filter：定制单个标注的信息窗内容
 * - cmspro.maps.marker.saved  Action：标注新增/更新后触发
 *
 * 本文件注册应用自身对这些钩子点的监听，演示其他应用的接入方式。
 */
class Hooks
{
    public function register(HookManager $hooks): void
    {
        // 第 4 个参数必须传 app_id，应用禁用时框架可自动移除钩子
        $hooks->registerAction(
            'cmspro.maps.marker.saved',
            [$this, 'onMarkerSaved'],
            10,
            ServiceProvider::APP_ID
        );
    }

    /** 标注保存后按需写入日志，便于观察扩展钩子执行时机。 */
    public function onMarkerSaved($marker, string $mode): void
    {
        if ((string) cmspro_maps_config('enable_hook_log', '0') !== '1') {
            return;
        }

        Log::info('地图应用：标注保存钩子触发', [
            'id'    => $marker->id ?? null,
            'title' => $marker->title ?? '',
            'mode'  => $mode,
        ]);
    }
}
