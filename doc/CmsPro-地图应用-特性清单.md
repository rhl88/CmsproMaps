# 地图应用 · 特性清单

> 版本：1.0.0 | 更新日期：2026-11-06
> 应用版本：1.0.0 | 应用 ID：`cmspro.maps`

> 本文档整理本应用覆盖的 CmsPro v5 框架特性，并标注对应实现位置，作为后续开发与二次开发的参考。

---

## 一、应用体系架构

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 1 | 目录隔离 | 应用代码统一存放在 `app/Apps/CmsproMaps/` | `app/Apps/CmsproMaps/` |
| 2 | 命名空间隔离 | 命名空间为 `App\Apps\CmsproMaps` | 全部 PHP 文件 |
| 3 | 数据库隔离 | 表前缀 `app_cmspro_maps_` | `Migrations/2026_11_06_000001_create_app_cmspro_maps_markers_table.php` |
| 4 | 视图隔离 | 视图命名空间 `cmspro.maps::` | `ServiceProvider.php` 的 `loadViewsFrom()` |
| 5 | 配置隔离 | 配置键 `apps.cmspro.maps`，配置项 code 前缀 `app_cmspro_maps_` | `Config/maps.php`、`ServiceProvider.php` |
| 6 | manifest.json | 应用元数据唯一声明源 | `manifest.json` |
| 7 | 单向依赖 | 应用调用框架 HookManager、ApiResponse 等公开能力，框架不感知本应用 | 全部 Service / Controller |

## 二、三终端全覆盖

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 8 | 后台管理端（admin） | 中间件 `['web','auth:admin','permission:admin']`，前缀 `/admin/cmspro/maps` | `Routes/admin.php`、`Controllers/Admin/` |
| 9 | 用户中心端（user） | 中间件 `['web','auth:web']`，按 `user_id` 隔离数据，前缀 `/user/cmspro/maps` | `Routes/user.php`、`Controllers/User/MarkerController.php` |
| 10 | 前端展示端（home） | 中间件 `['web']`，无认证，路径前缀可配置（默认 `/cmspro-maps`） | `Routes/home.php`、`Controllers/Home/MapController.php` |
| 11 | 前端 API（home-api） | 中间件 `['web','throttle:60,1']`，前缀 `/api/cmspro/maps` | `Routes/home-api.php`、`Controllers/HomeApi/GeoController.php` |

## 三、路由系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 12 | 路由按端拆分 | `admin.php` / `user.php` / `home.php` / `home-api.php` 四文件 | `Routes/` |
| 13 | 路由参数约束 | 路径参数统一 `->whereNumber('id')`，控制器参数不使用 `int` 类型提示 | `Routes/*.php` |
| 14 | API 统一响应 | 使用 `App\Http\Responses\ApiResponse`，Layui 列表接口使用顶层 `code/msg/count/data` | `Controllers/**` |
| 15 | 前台路径可配置 | 由 `access_path` 配置项决定，路由注册阶段直读 `config_items` | `ServiceProvider::accessPath()` |
| 16 | 路由占用声明 | `home_routes` 声明前台三条路径，供安装冲突检测 | `manifest.json` |

## 四、数据层

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 17 | 幂等迁移 | `up()` 检查 `Schema::hasTable()`，`down()` 使用 `dropIfExists()` | `Migrations/` |
| 18 | 表与字段备注 | 全部字段带 `->comment()`；MySQL 下表备注通过 `ALTER TABLE ... COMMENT` 添加 | `Migrations/` |
| 19 | 统一时间字段 | `create_time` / `update_time`，模型 `$casts` 与 `serializeDate()` 输出 `Y-m-d H:i:s` | `Models/MapMarker.php` |
| 20 | 索引设计 | `status`、`category`、`user_id`、`source_app + source_key` 四组索引 | `Migrations/` |
| 21 | Service 层兜底验证 | 任何入口均先验证再入库，避免空值写入 NOT NULL 列触发 500 | `Services/MarkerService.php` |
| 22 | 归属隔离 | `source_app` / `source_key` / `user_id` 支持其他应用写入与查询自己的点位 | `Models/MapMarker.php` |

## 五、钩子系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 23 | 自定义 Filter 钩子点 | `cmspro.maps.config`、`cmspro.maps.markers`、`cmspro.maps.marker.info` | `Services/MapService.php` |
| 24 | 自定义 Action 钩子点 | `cmspro.maps.marker.saved` | `Services/MarkerService.php` |
| 25 | 钩子注册传 app_id | 监听注册时第 4 参数固定传 `cmspro.maps` | `Hooks.php`、`ServiceProvider::registerHooks()` |
| 26 | 钩子链隔离 | Filter 回调异常被捕获并记录日志，不阻断地图渲染 | `Services/MapService::filter()` |

## 六、配置系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 27 | 配置组声明 | `basic` 与 `server` 两组，共 16 个配置项 | `manifest.json` |
| 28 | 默认值兜底 | 数据库无记录时回退 `Config/maps.php` | `Config/maps.php`、`Services/SettingService.php` |
| 29 | 三向同步 | `seedDefaultConfigs()` 以 manifest 为基准，新增写默认值、已有保留用户值、移除项清理残留 | `Install.php` |
| 30 | 敏感数据加密 | 7 个密钥类配置项使用 `Crypt::encryptString()`，按 `eyJpdiI6` 值特征兼容历史明文 | `Services/SettingService.php` |
| 31 | 配置缓存 | `Cache::remember` 3 600 秒，保存后主动 `forget` | `Services/SettingService.php` |
| 32 | 未配置友好提示 | 未配置密钥时页面与 JS 组件均给出明确提示，不显示空白或报错 | `Views/Home/maps/index.blade.php`、`Assets/js/cmspro-maps.js` |

## 七、权限系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 33 | 权限声明 | 5 个中文名称权限对象 | `manifest.json` |
| 34 | 后端校验 | 写操作在控制器内按权限码校验 | `Controllers/Admin/*.php` |
| 35 | 前端按钮权限 | 列表页注入 `admin.partials.permission-script`，按 `data-permission` 隐藏按钮 | `Views/Admin/markers/index.blade.php` |

## 八、安装 / 卸载 / 升级

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 36 | 迁移兜底 | `runMigrations()` 直接 `require` 迁移并写 `migrations` 表记录 | `Install.php` |
| 37 | 卸载回滚兜底 | `rollbackMigrations()` 逆序执行 `down()` 并删除迁移记录 | `Install.php` |
| 38 | 配置清理 | 卸载时删除本应用全部配置组与配置项 | `Install::removeConfigs()` |
| 39 | 升级同步 | `upgrade()` 重新执行迁移兜底与配置三向同步 | `Install.php` |
| 40 | 资源发布 | 由系统安装流程自动发布 `Assets/` 到 `public/apps/cmspro.maps/`，应用不自行创建目录 | `Assets/`、`ServiceProvider.php` |

## 九、视图规范

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 41 | 完整 HTML 结构 | 后台与用户端页面均为独立完整 HTML，不继承 `layouts.user` | `Views/Admin/`、`Views/User/` |
| 42 | 公共 CSS / JS | 引入 pear.css、font-awesome、admin.css、variables.css、reset.css、layui.js、pear.js | 全部后台与用户端视图 |
| 43 | AJAX 全局配置 | `$.ajaxSetup` 注入 CSRF Token 与 401 跳转 | 全部后台与用户端视图 |
| 44 | Blade 与 Layui 冲突处理 | 含 `{{# }}` 的模板块用 `@verbatim` 包裹 | `Views/Admin/markers/index.blade.php`、`Views/User/markers/index.blade.php` |
| 45 | 功能模块分目录 | `Views/Admin/markers/`、`Views/Admin/settings/`、`Views/User/markers/`、`Views/Home/maps/` | `Views/` |
| 46 | 固定底部按钮栏 | 表单页内容区 `calc(100vh - 52px)` 滚动，按钮栏与内容区同级 | `Views/Admin/markers/form.blade.php`、`Views/Admin/settings/index.blade.php` |

## 十、菜单系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 47 | 后台菜单 | 目录不声明 `path`，子菜单声明 `code` 且全局唯一 | `manifest.json` 的 `menus` |
| 48 | 用户端菜单 | 使用 `user_menus` 声明 | `manifest.json` |
| 49 | 前台导航 | `home_menus` 为扁平结构，每项均声明 `path` | `manifest.json` |

## 十一、地图能力特性

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 50 | 三家合规厂商 | 仅腾讯、高德、百度，白名单由 `MapProvider::all()` 强制约束 | `Services/MapProvider.php` |
| 51 | 官方 SDK 地址 | 固定官方域名，密钥由使用者在开放平台申请后从配置读取，代码不内置密钥 | `Services/MapProvider::sdkUrl()` |
| 52 | 坐标系统一 | 内部 GCJ-02，百度底图输出前转 BD-09，支持 WGS-84 / BD-09 输入 | `Services/CoordinateConverter.php` |
| 53 | 高德安全密钥 | JS API 2.0 强制 `securityJsCode`，在 SDK 加载前注入 | `Services/MapProvider::securityConfig()`、`Assets/js/cmspro-maps.js` |
| 54 | 统一 JS 组件 | `CmsproMaps.init()` / `CmsproMaps.pick()` 屏蔽三家 SDK 差异 | `Assets/js/cmspro-maps.js` |
| 55 | 信息窗 | 标题、地址、联系人、电话、图片、简介、附加文本、跳转链接，全部转义输出 | `Assets/js/cmspro-maps.js` |
| 56 | 服务端 Web API 代理 | 地理编码 / 逆地理编码，官方固定域名、参数白名单、超时与降级 | `Services/GeocodeService.php` |
| 57 | 密钥不回显 | 服务端密钥不进入前端配置，原始响应不下发前端 | `Services/GeocodeService.php` |
| 58 | 嵌入开关 | 关闭时嵌入页显式返回 404 与说明 | `Controllers/Home/MapController.php` |
| 59 | XSS 防护 | 信息窗 HTML 转义；跳转链接仅允许 `http(s)://`；JSON 输出使用 HEX 标志 | `Assets/js/cmspro-maps.js`、`Services/MarkerService.php` |
| 60 | 测试覆盖 | 65 个应用级测试用例，覆盖单元、功能、页面渲染与扩展钩子 | `Tests/` |

## 十二、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-11-06 | 初始版本：三家厂商适配、三终端、服务端代理、四类扩展接口、完整文档与测试 |
