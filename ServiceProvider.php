<?php

namespace App\Apps\CmsproMaps;

use App\Apps\CmsproMaps\Services\CategoryService;
use App\Apps\CmsproMaps\Services\GeocodeService;
use App\Apps\CmsproMaps\Services\MapService;
use App\Apps\CmsproMaps\Services\MarkerService;
use App\Apps\CmsproMaps\Services\SettingService;
use App\Models\ConfigItem;
use App\Services\HookManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * 地图应用 · 服务提供者
 *
 * 负责：加载应用辅助函数、合并默认配置、绑定服务单例、注册三终端路由、
 * 注册视图命名空间与扩展钩子。框架与应用之间保持单向依赖。
 */
class ServiceProvider extends BaseServiceProvider
{
    /** 应用根目录相对路径（基于 base_path()）。 */
    private const APP_PATH = 'app/Apps/CmsproMaps';

    /** 应用 ID：用于钩子归属与配置项 code 前缀。 */
    public const APP_ID = 'cmspro.maps';

    /** 配置键命名空间：config('apps.cmspro.maps.*')。 */
    public const CONFIG_KEY = 'apps.cmspro.maps';

    /** 视图命名空间：view('cmspro.maps::Admin.markers.index')。 */
    public const VIEW_NAMESPACE = 'cmspro.maps';

    /** 配置项 code 前缀：config_items.code = app_cmspro_maps_{name}。 */
    public const CONFIG_CODE_PREFIX = 'app_cmspro_maps_';

    /** 防止测试环境或重复 boot 造成路由重复注册。 */
    private bool $booted = false;

    public function register(): void
    {
        $helpers = base_path(self::APP_PATH . '/helpers.php');
        if (file_exists($helpers)) {
            require_once $helpers;
        }

        $this->mergeConfigFrom(
            base_path(self::APP_PATH . '/Config/maps.php'),
            self::CONFIG_KEY
        );

        $this->app->singleton(SettingService::class);
        $this->app->singleton(CategoryService::class);
        $this->app->singleton(MapService::class);
        $this->app->singleton(MarkerService::class);
        $this->app->singleton(GeocodeService::class);
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        $this->registerRoutes();
        $this->loadViewsFrom(
            base_path(self::APP_PATH . '/Views'),
            self::VIEW_NAMESPACE
        );
        $this->registerHooks();
    }

    /**
     * 三终端路由注册：
     * - 后台：/admin/cmspro/maps，中间件 web + auth:admin + permission:admin
     * - 用户端：/user/cmspro/maps，中间件 web + auth:web，数据按 user_id 隔离
     * - 前台：/cmspro-maps（路径前缀可配置），中间件 web，无认证
     * - 前台 API：/api/cmspro/maps，中间件 web + throttle:60,1
     */
    protected function registerRoutes(): void
    {
        Route::prefix('admin/cmspro/maps')
            ->middleware(['web', 'auth:admin', 'permission:admin'])
            ->name('cmspro.maps.admin.')
            ->group(base_path(self::APP_PATH . '/Routes/admin.php'));

        Route::prefix('user/cmspro/maps')
            ->middleware(['web', 'auth:web', \App\Apps\CmsproMaps\Http\Middleware\EnsureUserCenterEnabled::class])
            ->name('cmspro.maps.user.')
            ->group(base_path(self::APP_PATH . '/Routes/user.php'));

        Route::prefix($this->accessPath())
            ->middleware(['web'])
            ->name('cmspro.maps.home.')
            ->group(base_path(self::APP_PATH . '/Routes/home.php'));

        Route::prefix('api/cmspro/maps')
            ->middleware(['web', 'throttle:60,1', \App\Apps\CmsproMaps\Http\Middleware\ForceJsonResponse::class])
            ->name('cmspro.maps.api.')
            ->group(base_path(self::APP_PATH . '/Routes/home-api.php'));
    }

    /**
     * 读取前台路径前缀（路由注册阶段专用）。
     *
     * 此处不走带 Cache 的 cmspro_maps_config()：路由注册发生在极早期，
     * 缓存驱动可能尚未初始化，且路由必须反映配置的实时值。
     */
    protected function accessPath(): string
    {
        try {
            $value = ConfigItem::where('code', self::CONFIG_CODE_PREFIX . 'access_path')->value('value');
            if ($value !== null && $value !== '') {
                return trim((string) $value, '/');
            }
        } catch (\Throwable $e) {
            // 安装前 config_items 表可能不存在，降级到默认前缀
        }

        return (string) config(self::CONFIG_KEY . '.access_path', 'cmspro-maps');
    }

    /** 注册本应用监听的钩子（系统通道与应用通道二选一，避免回调重复执行）。 */
    protected function registerHooks(): void
    {
        try {
            /** @var HookManager $hookManager */
            $hookManager = $this->app->make(HookManager::class);
            $registered = $hookManager->getRegisteredHooks(self::APP_ID);

            if (! empty($registered['actions']) || ! empty($registered['filters'])) {
                return;
            }

            (new Hooks())->register($hookManager);
        } catch (\Throwable $e) {
            // 钩子注册失败不应阻断应用启动
        }
    }
}
