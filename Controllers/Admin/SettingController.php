<?php

namespace App\Apps\CmsproMaps\Controllers\Admin;

use App\Apps\CmsproMaps\Services\MapProvider;
use App\Apps\CmsproMaps\Services\SettingService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

/**
 * 后台 · 应用设置
 *
 * 密钥由使用者自行到各开放平台申请后填入，页面不回显已保存的明文密钥；
 * 密码框留空表示不修改已配置的密钥。
 */
class SettingController extends Controller
{
    public function __construct(private SettingService $settings)
    {
    }

    public function index()
    {
        $values = [];
        $hasKeys = [];
        foreach (array_keys((array) config('apps.cmspro.maps', [])) as $key) {
            $value = (string) $this->settings->get($key, '');
            $values[$key] = in_array($key, SettingService::ENCRYPTED_CODES, true) ? '' : $value;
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

        $data = $request->all();
        unset($data['_token'], $data['_method']);

        // 密码框留空 = 保留原有密钥，避免误清空
        foreach (SettingService::ENCRYPTED_CODES as $key) {
            if (array_key_exists($key, $data) && trim((string) $data[$key]) === '') {
                unset($data[$key]);
            }
        }

        if (isset($data['provider']) && ! MapProvider::isValid((string) $data['provider'])) {
            return response()->json(ApiResponse::error(40001, '不支持的地图厂商'));
        }
        if (isset($data['default_zoom']) && ((int) $data['default_zoom'] < 3 || (int) $data['default_zoom'] > 18)) {
            return response()->json(ApiResponse::error(40001, '缩放级别须在 3 ~ 18 之间'));
        }

        $this->settings->set($data);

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
