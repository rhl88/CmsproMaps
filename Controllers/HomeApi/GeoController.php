<?php

namespace App\Apps\CmsproMaps\Controllers\HomeApi;

use App\Apps\CmsproMaps\Services\GeocodeService;
use App\Apps\CmsproMaps\Services\MapService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

/** 前台公开 API：点位数据、地理编码、逆地理编码（throttle:60,1）。 */
class GeoController extends Controller
{
    public function __construct(
        private MapService $map,
        private GeocodeService $geo
    ) {
    }

    /** 供统一 JS 组件按需加载点位。 */
    public function markers(Request $request)
    {
        $filters = [];
        $ids = trim((string) $request->input('ids', ''));
        if ($ids !== '') {
            $filters['ids'] = array_values(array_filter(array_map('intval', explode(',', $ids))));
        }

        foreach (['category', 'source_app', 'source_key'] as $key) {
            $value = trim((string) $request->input($key, ''));
            if ($value !== '') {
                $filters[$key] = $value;
            }
        }
        $filters['limit'] = max(1, min(1000, (int) $request->input('limit', 500)));

        return response()->json(ApiResponse::success($this->map->markers($filters)));
    }

    public function geocode(Request $request)
    {
        $provider = $request->input('provider');

        return response()->json($this->geo->geocode(
            (string) $request->input('address', ''),
            (string) $request->input('region', ''),
            is_string($provider) ? $provider : null
        ));
    }

    public function regeocode(Request $request)
    {
        $lng = $request->input('lng');
        $lat = $request->input('lat');
        $provider = $request->input('provider');

        if (! is_numeric($lng) || ! is_numeric($lat)) {
            return response()->json(ApiResponse::error(40001, '经纬度必须为有效数字'));
        }

        return response()->json($this->geo->regeocode(
            (float) $lng,
            (float) $lat,
            is_string($provider) ? $provider : null
        ));
    }
}
