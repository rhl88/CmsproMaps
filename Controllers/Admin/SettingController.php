<?php

namespace App\Apps\CmsproMaps\Controllers\Admin;

use App\Apps\CmsproMaps\Services\MapProvider;
use App\Apps\CmsproMaps\Services\SettingService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * 后台 · 应用设置
 *
 * 密钥由使用者自行到各开放平台申请后填入，落库使用 Crypt 加密；
 * 设置页按开发文档 12A.5 明文回显已配置值，清空文本框并保存即删除该密钥。
 */
class SettingController extends Controller
{
    public function __construct(private SettingService $settings)
    {
    }

    public function index()
    {
        if (! $this->hasPermission('cmspro.maps.setting.manage')) {
            return response('无权查看地图设置', 403);
        }

        $values = [];
        $hasKeys = [];
        foreach (SettingService::ALLOWED_KEYS as $key) {
            // get() 自动解密敏感项，按开发文档 12A.5 在文本框直接明文回显
            $value = (string) $this->settings->get($key, '');
            $values[$key] = $value;
            if (in_array($key, SettingService::ENCRYPTED_CODES, true)) {
                $hasKeys[$key] = $value !== '';
            }
        }

        return view('cmspro.maps::Admin.settings.index', [
            'values'  => $values,
            'hasKeys' => $hasKeys,
        ]);
    }

    public function update(Request $request)
    {
        if (! $this->hasPermission('cmspro.maps.setting.manage')) {
            return response()->json(ApiResponse::error(40301, '无权修改地图设置'));
        }

        // 仅接收白名单内的配置项，禁止 $request->all() 带入任意字段
        // 文本框明文回显，提交空值即表示删除该密钥
        $data = $request->only(SettingService::ALLOWED_KEYS);

        if (isset($data['provider']) && ! MapProvider::isValid((string) $data['provider'])) {
            return response()->json(ApiResponse::error(40001, '不支持的地图厂商'));
        }
        if (isset($data['default_zoom']) && ((int) $data['default_zoom'] < 3 || (int) $data['default_zoom'] > 18)) {
            return response()->json(ApiResponse::error(40001, '缩放级别须在 3 ~ 18 之间'));
        }

        $this->settings->set($data);

        // access_path 属于路由类配置，保存后必须清缓存才能生效
        Artisan::call('route:clear');
        Artisan::call('config:clear');

        return response()->json(ApiResponse::success(null, '保存成功'));
    }

    private function hasPermission(string $code): bool
    {
        $user = auth('admin')->user();
        if ($user === null) {
            return false;
        }
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return (bool) $user->hasPermission($code);
    }
}
