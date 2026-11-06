<?php

namespace App\Apps\CmsproMaps\Controllers\Home;

use App\Apps\CmsproMaps\Services\MapService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** 前台 · 独立展示页 / 单点位页 / iframe 嵌入页（无认证）。 */
class MapController extends Controller
{
    public function __construct(private MapService $map)
    {
    }

    public function index()
    {
        return view('cmspro.maps::Home.maps.index', [
            'title'  => '地图展示',
            'config' => $this->map->renderConfig(['height' => '520px']),
        ]);
    }

    public function show($id)
    {
        return view('cmspro.maps::Home.maps.index', [
            'title'  => '位置详情',
            'config' => $this->map->renderConfig(['height' => '520px', 'ids' => [(int) $id]]),
        ]);
    }

    /** 嵌入页：只接受白名单查询参数，关闭开关时返回 404。 */
    public function embed(Request $request)
    {
        if ((string) cmspro_maps_config('allow_embed', '1') !== '1') {
            // 框架异常处理器会把 abort(404) 渲染成 200 页面，故显式返回 404 响应
            return response()->view('cmspro.maps::Home.maps.closed', [], 404);
        }

        $options = ['embed' => true, 'height' => '100%'];

        foreach (['provider', 'category', 'source_app', 'source_key'] as $key) {
            $value = trim((string) $request->input($key, ''));
            if ($value !== '') {
                $options[$key] = $value;
            }
        }

        $ids = trim((string) $request->input('ids', ''));
        if ($ids !== '') {
            $options['ids'] = array_values(array_filter(array_map('intval', explode(',', $ids))));
        }

        foreach (['lng', 'lat', 'zoom'] as $key) {
            if ($request->filled($key) && is_numeric($request->input($key))) {
                $options[$key] = (float) $request->input($key);
            }
        }

        return view('cmspro.maps::Home.maps.embed', [
            'config' => $this->map->renderConfig($options),
        ]);
    }
}
