<?php

namespace App\Apps\CmsproMaps\Http\Middleware;

use App\Apps\CmsproMaps\Services\SettingService;
use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;

/**
 * 用户端开关中间件：关闭后禁止访问用户端页面与接口。
 *
 * 菜单状态由 SettingService 保存开关时同步到 admin_menus，
 * 此中间件兜底拦截直接输入 URL 的访问。
 */
class EnsureUserCenterEnabled
{
    public function handle(Request $request, Closure $next)
    {
        if (! app(SettingService::class)->userEnabled()) {
            if ($request->expectsJson() || str_contains($request->path(), '/api/')) {
                return response()->json(ApiResponse::error(40301, '用户端功能已关闭'));
            }

            abort(403, '用户端功能已关闭');
        }

        return $next($request);
    }
}