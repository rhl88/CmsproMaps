<?php

namespace App\Apps\CmsproMaps\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * 应用级「强制 JSON 响应」中间件。
 *
 * 保证 validate() 等抛出的异常按 expectsJson() 走 JSON 分支，
 * 避免前端以 fetch 调用应用 API 时校验失败被转成 302 重定向。
 * 仅挂载到 API 路由组，不影响页面路由的 HTML 响应。
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
