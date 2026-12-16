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
        $id = (int) $id;
        $config = $this->map->renderConfig(['height' => '520px', 'ids' => [$id]]);

        // 图片与跳转链接在服务端统一净化，保证详情卡片、信息窗与页面注入的配置三处同源；
        // 图片允许 http(s) 或本站根路径（附件管理返回 /uploads/... 相对地址），跳转链接仅允许 http(s)
        foreach ($config['markers'] as &$item) {
            $image = (string) ($item['image'] ?? '');
            if (! preg_match('#^(https?://|/(?!/))#i', $image) || preg_match('#[\s"\'<>\\\\]#', $image)) {
                $item['image'] = '';
            }
            if (! preg_match('#^https?://#i', (string) ($item['link_url'] ?? ''))) {
                $item['link_url'] = '';
            }
        }
        unset($item);

        // 按 ID 精确取点位：扩展钩子可能向 markers 注入额外数据
        $marker = null;
        foreach ($config['markers'] as $item) {
            if ((string) ($item['id'] ?? '') === (string) $id) {
                $marker = $item;
                break;
            }
        }

        if ($marker !== null) {
            // markers 已按目标厂商坐标系转换，与 center 同源，直接赋值避免二次转换
            $config['center'] = [
                'lng' => (float) $marker['lng'],
                'lat' => (float) $marker['lat'],
            ];
            $config['autoOpenInfo'] = true;
        }

        return view('cmspro.maps::Home.maps.index', [
            'title'    => '位置详情',
            'config'   => $config,
            'marker'   => $marker,
            'isSingle' => true,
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
