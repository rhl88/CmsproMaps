# 地图应用 · 特性清单

> 版本：1.0.21 | 更新日期：2026-12-16
> 应用版本：1.0.21 | 应用 ID：`cmspro.maps`

> 本文档整理本应用覆盖的 CmsPro v5 框架特性，并标注对应实现位置，作为后续开发与二次开发的参考。

---

## 一、应用体系架构

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 1 | 目录隔离 | 应用代码统一存放在 `app/Apps/CmsproMaps/` | `app/Apps/CmsproMaps/` |
| 2 | 命名空间隔离 | 命名空间为 `App\Apps\CmsproMaps` | 全部 PHP 文件 |
| 3 | 数据库隔离 | 表前缀 `app_cmspro_maps_`，标注表与分类表共两张 | `Migrations/2026_11_06_000001_create_app_cmspro_maps_markers_table.php`、`Migrations/2026_11_07_000001_create_app_cmspro_maps_categories_table.php` |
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
| 11 | 前端 API（home-api） | 中间件 `['web','throttle:60,1',ForceJsonResponse]`，前缀 `/api/cmspro/maps` | `Routes/home-api.php`、`Controllers/HomeApi/GeoController.php` |

## 三、路由系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 12 | 路由按端拆分 | `admin.php` / `user.php` / `home.php` / `home-api.php` 四文件 | `Routes/` |
| 13 | 路由参数约束 | 路径参数统一 `->whereNumber('id')`，控制器参数不使用 `int` 类型提示 | `Routes/*.php` |
| 14 | API 统一响应 | 使用 `App\Http\Responses\ApiResponse`，Layui 列表接口使用顶层 `code/msg/count/data` | `Controllers/**` |
| 15 | 前台路径可配置 | 由 `access_path` 配置项决定，路由注册阶段直读 `config_items` | `ServiceProvider::accessPath()` |
| 16 | 路由占用声明 | `home_routes` 声明前台三条路径，供安装冲突检测 | `manifest.json` |
| 17 | 强制 JSON 响应 | admin / user 的 `api` 分组与 home-api 全部挂载应用内 `ForceJsonResponse`，把 `Accept` 置为 `application/json`，避免 `validate()` 失败返回 302 | `Http/Middleware/ForceJsonResponse.php`、`Routes/admin.php`、`Routes/user.php`、`ServiceProvider.php` |

## 四、数据层

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 18 | 幂等迁移 | `up()` 检查 `Schema::hasTable()`，`down()` 使用 `dropIfExists()` | `Migrations/` |
| 19 | 表与字段备注 | 全部字段带 `->comment()`；MySQL 下表备注通过 `ALTER TABLE ... COMMENT` 添加 | `Migrations/` |
| 20 | 统一时间字段 | `create_time` / `update_time`，两个模型的 `$casts` 与 `serializeDate()` 统一输出 `Y-m-d H:i:s` | `Models/MapMarker.php`、`Models/MapCategory.php` |
| 21 | 索引设计 | 标注表 `status`、`category`、`category_id`、`user_id`、`source_app + source_key`；分类表 `name` 唯一索引与 `status + sort` 组合索引 | `Migrations/` |
| 22 | Service 层兜底验证 | 任何入口均先验证再入库，避免空值写入 NOT NULL 列触发 500 | `Services/MarkerService.php` |
| 23 | 归属隔离 | `source_app` / `source_key` / `user_id` 支持其他应用写入与查询自己的点位 | `Models/MapMarker.php` |

## 五、钩子系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 24 | 自定义 Filter 钩子点 | `cmspro.maps.config`、`cmspro.maps.markers`、`cmspro.maps.marker.info` | `Services/MapService.php` |
| 25 | 自定义 Action 钩子点 | `cmspro.maps.marker.saved` | `Services/MarkerService.php` |
| 26 | 钩子注册传 app_id | 监听注册时第 4 参数固定传 `cmspro.maps` | `Hooks.php`、`ServiceProvider::registerHooks()` |
| 27 | 钩子链隔离 | Filter 回调异常被捕获并记录日志，不阻断地图渲染 | `Services/MapService::filter()` |
| 28 | 钩子日志开关 | 设置页提供「记录钩子日志」开关（`enable_hook_log`），与 manifest 声明一致 | `Views/Admin/settings/index.blade.php`、`manifest.json` |

## 六、配置系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 29 | 配置组声明 | `basic` 与 `server` 两组，共 16 个配置项 | `manifest.json` |
| 30 | 默认值兜底 | 数据库无记录时回退 `Config/maps.php` | `Config/maps.php`、`Services/SettingService.php` |
| 31 | 三向同步 | `seedDefaultConfigs()` 以 manifest 为基准，新增写默认值、已有保留用户值、移除项清理残留 | `Install.php` |
| 32 | 敏感数据加密 | 7 个密钥类配置项使用 `Crypt::encryptString()`，按 `eyJpdiI6` 值特征兼容历史明文 | `Services/SettingService.php` |
| 33 | 配置缓存 | `Cache::remember` 3 600 秒，保存后主动 `forget` | `Services/SettingService.php` |
| 34 | 写入白名单 | `ALLOWED_KEYS` 仅接受 manifest 声明的 16 个键，控制器用 `$request->only()` 过滤，禁止写入任意 code | `Services/SettingService.php`、`Controllers/Admin/SettingController.php` |
| 35 | 分组归属解析 | `resolveConfigGroupMap()` 以 manifest 为唯一基准解析 `name → group_id`，新建配置项不再全部归入第一组 | `Services/SettingService.php` |
| 36 | 保存后清缓存 | 保存设置后执行 `Artisan::call('route:clear')` 与 `config:clear`，厂商切换与前台路径即时生效 | `Controllers/Admin/SettingController.php` |
| 37 | 未配置友好提示 | 未配置密钥时页面与 JS 组件均给出明确提示，不显示空白或报错 | `Views/Home/maps/index.blade.php`、`Assets/js/cmspro-maps.js` |

## 七、权限系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 38 | 权限声明 | 5 个中文名称权限对象 | `manifest.json` |
| 39 | 全端后端校验 | 页面、列表读接口与写操作均按权限码校验，无权限返回 403 / `40301` | `Controllers/Admin/MarkerController.php`、`Controllers/Admin/SettingController.php` |
| 40 | 前端按钮权限 | 列表页注入 `admin.partials.permission-script`，`done` 回调按 `data-permission` 隐藏按钮 | `Views/Admin/markers/index.blade.php`、`Views/Admin/settings/index.blade.php` |

## 八、安装 / 卸载 / 升级

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 41 | 迁移兜底 | `runMigrations()` 直接 `require` 迁移并写 `migrations` 表记录 | `Install.php` |
| 42 | 卸载回滚兜底 | `rollbackMigrations()` 逆序执行 `down()` 并删除迁移记录 | `Install.php` |
| 43 | 配置清理 | 卸载时删除本应用全部配置组与配置项 | `Install::removeConfigs()` |
| 44 | 升级同步 | `upgrade()` 重新执行迁移兜底与配置三向同步，并按 `fromVersion` 调用 `removeObsoleteFiles()` | `Install.php` |
| 45 | 废弃文件清单 | 1.0.0 → 1.0.1 显式清理平铺在 `Views/Home/` 的三个旧视图，避免解压覆盖后残留被视图查找命中 | `Install::removeObsoleteFiles()` |
| 46 | 资源发布 | 由系统安装流程自动发布 `Assets/` 到 `public/apps/cmspro.maps/`，应用不自行创建目录 | `Assets/`、`ServiceProvider.php` |
| 47 | 发布排除清单 | 根目录 `.exportignore` 排除 `.git/`、`.gitignore`、`Tests/`、`tests/` 与运行产物，避免只读 `.git/objects` 导致 `ZipArchive::extractTo()` 失败 | `.exportignore` |

## 九、视图规范

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 48 | 完整 HTML 结构 | 后台与用户端页面均为独立完整 HTML，不继承 `layouts.user` | `Views/Admin/`、`Views/User/` |
| 49 | 公共 CSS / JS | 引入 pear.css、font-awesome、admin.css、variables.css、reset.css、layui.js、pear.js | 全部后台与用户端视图 |
| 50 | AJAX 全局配置 | `$.ajaxSetup` 注入 CSRF Token 与 401 跳转 | 全部后台与用户端视图 |
| 51 | Blade 与 Layui 冲突处理 | 含 `{{# }}` 的模板块用 `@verbatim` 包裹 | `Views/Admin/markers/index.blade.php`、`Views/User/markers/index.blade.php` |
| 52 | 功能模块分目录 | `Views/Admin/markers/`、`Views/Admin/settings/`、`Views/User/markers/`、`Views/Home/maps/` | `Views/` |
| 53 | 固定底部按钮栏 | 表单页内容区 `calc(100vh - 52px)` 滚动，按钮栏与内容区同级 | `Views/Admin/markers/form.blade.php`、`Views/Admin/settings/index.blade.php` |
| 54 | 分页参数统一 | Layui `request: { pageName: 'page', limitName: 'per_page' }`，后台与用户端统一读 `per_page` | `Views/Admin/markers/index.blade.php`、`Views/User/markers/index.blade.php`、`Controllers/**` |
| 55 | 交互反馈 | `skin:false`、`layer.load()`、防重复点击、AJAX `error` 解析 `message`、401 提前返回、`layer.confirm(..., { icon: 3 })`、弹窗 `shade/shadeClose/closeBtn` | 全部后台与用户端视图 |
| 56 | Design Token 与可访问性 | `:root` 语义色板、移除自定义字体栈、`aria-*` / `role` / `focus-visible` / `prefers-reduced-motion` | `Assets/css/cmspro-maps.css`、全部视图 |

## 十、菜单系统

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 57 | 后台菜单 | 目录不声明 `path`，子菜单声明 `code` 且全局唯一 | `manifest.json` 的 `menus` |
| 58 | 用户端菜单 | 使用 `user_menus` 声明 | `manifest.json` |
| 59 | 前台导航 | `home_menus` 为扁平结构，每项均声明 `path` | `manifest.json` |

## 十一、地图能力特性

| # | 特性 | 说明 | 实现位置 |
|---|------|------|---------|
| 60 | 三家合规厂商 | 仅腾讯、高德、百度，白名单由 `MapProvider::all()` 强制约束 | `Services/MapProvider.php` |
| 61 | 官方 SDK 地址 | 固定官方域名，密钥由使用者在开放平台申请后从配置读取，代码不内置密钥 | `Services/MapProvider::sdkUrl()` |
| 62 | 坐标系统一 | 内部 GCJ-02，百度底图输出前转 BD-09，支持 WGS-84 / BD-09 输入 | `Services/CoordinateConverter.php` |
| 63 | 高德安全密钥 | JS API 2.0 强制 `securityJsCode`，在 SDK 加载前注入 | `Services/MapProvider::securityConfig()`、`Assets/js/cmspro-maps.js` |
| 64 | 统一 JS 组件 | `CmsproMaps.init()` / `pick()`（返回上下文带 `locate(lng, lat)` 定位）/ `toInternal()` / `toast()` 屏蔽三家 SDK 差异 | `Assets/js/cmspro-maps.js` |
| 65 | 骨架屏与 Toast | 加载官方 SDK 前渲染骨架屏，失败或未配置密钥时给出语义色轻提示 | `Assets/js/cmspro-maps.js`、`Assets/css/cmspro-maps.css` |
| 66 | 信息窗 | 标题、地址、联系人、电话、图片、简介、附加文本、跳转链接，全部转义输出 | `Assets/js/cmspro-maps.js` |
| 67 | 服务端 Web API 代理 | 地理编码 / 逆地理编码，官方固定域名、参数白名单、超时与降级 | `Services/GeocodeService.php` |
| 68 | 密钥明文回显与加密存储 | 7 个密钥项落库使用 `Crypt` 加密，设置页文本框经解密后明文回显（开发文档 12A.5）；清空并保存即删除密钥；服务端密钥仍不进入公开 API 响应 | `Services/SettingService.php`、`Controllers/Admin/SettingController.php`、`Views/Admin/settings/index.blade.php` |
| 69 | 嵌入开关 | 关闭时嵌入页显式返回 404 与说明 | `Controllers/Home/MapController.php` |
| 70 | XSS 防护 | 信息窗 HTML 转义；设置页明文密钥经 Blade `{{ }}` 转义；跳转链接仅允许 `http(s)://`；JSON 输出使用 HEX 标志 | `Assets/js/cmspro-maps.js`、`Views/Admin/settings/index.blade.php`、`Services/MarkerService.php` |
| 71 | 测试覆盖 | 121 个应用级测试用例（404 assertions，含 13 个验收回归 + 7 个密钥明文回显回归 + 5 个列表链接回归 + 23 个分类回归 + 8 个表单控件回归），覆盖单元、功能、页面渲染、权限、缓存与扩展钩子 | `Tests/` |
| 72 | 列表名称前台链接 | 后台标注名称渲染为 `target="_blank"` 链接，指向 `/{access_path}/{id}`；前缀由服务端注入、不硬编码，名称与 URL 均经 HTML 转义 | `Views/Admin/markers/index.blade.php` |
| 73 | 分类实体化 | 新建 `app_cmspro_maps_categories` 表，标注表新增 `category_id` 关联列，保留 `category` 名称快照 | `Migrations/2026_11_07_000001_*`、`Models/MapCategory.php` |
| 74 | 存量分类自动导入 | 迁移内调用 `importLegacyCategories()`，历史分类名去重建类并回填关联 ID，幂等可重复执行 | `Services/CategoryService.php` |
| 75 | 改名同步与删除拦截 | 分类改名在事务内同步刷新关联标注名称快照；仍被标注引用时拒绝删除并给出引用数量 | `Services/CategoryService.php` |
| 76 | 筛选参数双向兼容 | `category` 同时接受分类 ID 与分类名称，无法解析时回退名称快照，既有前台 API / 嵌入参数不受影响 | `Services/CategoryService.php`、`Services/MarkerService.php` |
| 77 | 分类管理弹窗 | 后台标注列表搜索行最右侧「分类管理」按钮以 iframe 打开分类页，支持增删改查与关键词搜索；复用标注权限，不新增 manifest 权限 | `Views/Admin/markers/index.blade.php`、`Views/Admin/categories/index.blade.php`、`Controllers/Admin/CategoryController.php` |
| 78 | 弹窗联动刷新 | 分类弹窗关闭后自动刷新搜索下拉选项与标注列表，分类名拼入 HTML 前统一转义 | `Views/Admin/markers/index.blade.php` |
| 79 | 两处分类下拉 | 搜索条件改为下拉（默认「全部」）、标注表单改为 `category_id` 下拉；选项由服务端按分类表注入，首屏无闪烁 | `Views/Admin/markers/index.blade.php`、`Views/Admin/markers/form.blade.php`、`Controllers/Admin/MarkerController.php` |
| 80 | 停用分类兼容 | 编辑旧标注时，已停用分类仍作为「（已停用）」选项保留并选中，避免保存时静默清空分类 | `Controllers/Admin/MarkerController::categoryOptions()` |
| 81 | SQL 升级脚本 | 提供幂等 MySQL / MariaDB 正向脚本、数据验证语句与回滚方案，随应用包发布 | `sql/V2026110701__create_app_cmspro_maps_categories_table.sql` |
| 82 | 图标 / 颜色改为下拉 | 表单拆为「标注图标」「标注颜色」两个独立行，图标 5 种形状、颜色 6 个语义色可选；历史自定义值自动保留为选项，不再要求手填文本 | `Controllers/Admin/MarkerController.php`、`Views/Admin/markers/form.blade.php` |
| 83 | 颜色实时预览与布局修复 | 下拉旁展示色块与色值，选择后立即反馈；固定标签宽度 110px、控件缩进 120px、清除浮动并加大行距，消除长标签文字被输入框压住 | `Views/Admin/markers/form.blade.php` |
| 84 | 图标与颜色真实生效 | 前端组件按点位 `icon` / `color` 动态生成 SVG：腾讯 MultiMarker 独立样式、高德独立 Icon、百度 `setIcon` 带兜底；颜色仅接受 6 位十六进制白名单，非法值回退默认色 | `Assets/js/cmspro-maps.js` |

## 十二、合规例外备案

| 编号 | 例外内容 | 处理方式 | 文档位置 |
|------|---------|---------|---------|
| A02 | 三家官方 JS SDK 在线加载，与「资源完全本地化」条款冲突 | 保留在线加载，应用自有资源全部本地化；限制为三家官方域名；SDK 不可用有骨架屏与 Toast | 使用指南 4.5 |

原例外 A06（密钥字段不回显明文）已于 1.0.2 按开发文档 12A.5 整改完成，不再是例外项。

## 十三、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-11-06 | 初始版本：三家厂商适配、三终端、服务端代理、四类扩展接口、完整文档与测试 |
| 1.0.1 | 2026-11-06 | 六维度验收整改：设置白名单与分组解析、全端权限校验、强制 JSON 中间件、分页 `per_page`、缓存清理、升级废弃清单、`.exportignore`、交互与可访问性整改、13 个回归用例；A02 / A06 备案为例外 |
| 1.0.2 | 2026-11-07 | 设置页密钥改为文本框明文回显，撤销 A06 例外；清空即删除密钥，落库仍加密；新增 7 个回归用例，应用级测试增至 85 个 |
| 1.0.3 | 2026-11-07 | 后台列表标注名称链接到前台单点位页，路径前缀由服务端注入；新增 5 个回归用例，应用级测试增至 90 个 |
| 1.0.4 | 2026-11-07 | 标注分类实体化：新建分类表与 `category_id` 关联列、存量自动导入、改名同步与删除拦截、筛选 ID/名称双向兼容；后台新增分类管理弹窗与两处分类下拉，停用分类编辑兼容；提供 SQL 升级脚本；新增 23 个回归用例，应用级测试增至 113 个 |
| 1.0.5 | 2026-11-07 | 标注表单图标 / 颜色改为下拉选择并拆分独立表单行，修复标签文字被输入框遮挡；颜色带实时色块预览、历史自定义值兼容；前端组件按点位图标与颜色动态生成标记（三家 SDK 分别适配）；新增 8 个回归用例，应用级测试增至 121 个（404 assertions） |
| 1.0.6 | 2026-11-07 | 修复百度地图 GL v1.0 异步加载导致的「SDK 未就绪」：`sdkUrl()` 带官方 `callback`，引导脚本改用 `appendChild` 加载真正 SDK；前端注册全局回调、忽略引导脚本 `onload`、按 `BMapGL.Map` 判定就绪、15 秒超时兜底与失败重试，扩展方旧版地址自动补齐回调参数；新增 6 个回归用例，应用级测试增至 127 个（424 assertions）；无数据库变更 |
| 1.0.7 | 2026-11-07 | 单点位页直接展示标注详情卡片（标题、图片、地址、联系人、电话、简介、扩展信息、跳转链接，字段与信息窗一致；文本转义、图片与链接仅允许 http(s)）；地图以该点位为中心并自动打开信息窗，三家 SDK 分别适配；标注不存在 / 停用时显示友好提示而非空地图；新增 11 个回归用例，应用级测试增至 138 个（466 assertions）；无数据库变更 |
| 1.0.8 | 2026-11-07 | 应用设置页改为「地图厂商 / 默认视图 / 服务端 Web API 代理」三个 Tab 分组（`Views/Admin/settings/index.blade.php`），三组配置共用同一表单与保存按钮；应用图标重绘；无数据库变更，138 个用例全部通过 |
| 1.0.9 | 2026-12-16 | 设置页「地图厂商」Tab 只显示当前默认厂商的密钥表单：三个厂商表单包在 `.provider-panel[data-provider]` 面板内，首屏由后端给所选厂商加 `.is-active`（未配置或非法值回退腾讯），前端监听 `form.on('select(provider)')` 切换显示；隐藏面板仍在 DOM 与表单内，保存时字段一并提交、其他厂商已填密钥不丢；新增 `SettingProviderPanelTest` 5 个回归用例，应用级测试 143 个（498 assertions）；无数据库变更 |
| 1.0.10 | 2026-12-16 | 标注表单：分类 / 经度 / 纬度合并到同一行（`.cmspro-maps-inline-row` 弹性三格，窄屏自动换行）；地图选点上方新增关键词搜索框（`#mapKeyword` + `#btnMapSearch`，回车或点击触发），调用 `mapConfig.geocodeUrl`（服务端地理编码代理）取 GCJ-02 坐标，回填经纬度并调用 `pick()` 上下文的 `locate(lng, lat)` 平移地图与放置定位标记（腾讯 / 高德 / 百度分别适配，百度做 GCJ-02 → BD-09 转换）；组件版本号同步 1.0.10；新增 `MarkerFormSearchTest` 5 个回归用例，应用级测试 148 个（534 assertions）；无数据库变更 |
| 1.0.11 | 2026-12-16 | 标注表单改用 Tab 分组（`lay-filter="markerTab"`）：「地图信息」Tab 内经度 / 纬度同一行（`.cmspro-maps-inline-row` 弹性两格）→ 地点搜索（输入框 + 搜索按钮 + 搜索结果列表 `#mapSearchResults`）→ 地图选点（`#marker-picker`）；标注名称、分类、地址、联系人等其余字段全部归入「标注信息」Tab；地点搜索改为直接调用所选厂商前端 JS SDK 的地点检索：腾讯 `TMap.service.Suggestion`（`MapProvider::sdkUrl()` 腾讯地址新增 `libraries=service`）、高德按需 `AMap.PlaceSearch`、百度 `BMapGL.LocalSearch`（结果 BD-09 转内部 GCJ-02）；`pick()` 上下文新增 `search(keyword)`；点击结果回填经纬度并调用 `locate(lng, lat)` 定位，不再依赖服务端 Web API 代理与服务端密钥；组件版本号同步 1.0.11；`MarkerFormSearchTest` 更新为 6 个回归用例，应用级测试 149 个（594 assertions）；无数据库变更 |
| 1.0.12 | 2026-12-16 | 标注表单「信息窗图片」新增上传功能：地址输入框右侧「上传图片」按钮（`#btnUploadImage`）触发隐藏文件输入（`#imageFileInput`，`accept="image/*"`，不设 name 不随表单提交），调用系统附件上传接口 `/api/admin/attachments/upload`（`files[]`），成功后回填 `#image` 并刷新缩略图预览（`#imagePreviewBox` / `#imagePreview`），支持「移除」（`#btnRemoveImage`）与失败原因提示；手动输入 http(s) 地址实时预览，非 http(s) 协议不渲染；编辑页回填后同步预览；新增 `MarkerFormImageUploadTest` 4 个回归用例，应用级测试 153 个（628 assertions）；无数据库变更 |
| 1.0.13 | 2026-12-16 | 修复设置页「地图厂商」Tab「默认厂商」下拉被容器遮挡：`.settings-tab` 由 `overflow: hidden` 改为 `overflow: visible`（顶部圆角由 `.layui-tab-title` 自身补齐），下拉所在表单项增加 `.provider-select-item`（`position: relative; z-index: 30`），`.provider-select-item .layui-form-select dl` 层级设为 `9999`；标注表单 `.cmspro-maps-tab` 同步改为 `overflow: visible` 防止同类裁剪；新增 2 个回归用例，应用级测试 155 个（638 assertions）；无数据库变更 |
| 1.0.14 | 2026-12-16 | 标注表单「信息窗图片」在「上传图片」右侧新增「选择图片」按钮（`#btnPickImage`）：通过 `parent.layer.open` 打开框架附件选择器 `/admin/attachment?picker=1`（独立页时回退本地 `layer.open`），选中附件后读取 `sessionStorage.selectedAttachmentUrl` 回填 `#image` 并刷新缩略图预览（同步清理批量回传 key）；新增 3 个回归用例，应用级测试 158 个（661 assertions）；无数据库变更 |
| 1.0.15 | 2026-12-16 | 修复百度地图检索返回 BD09MC 墨卡托米制坐标导致保存报「经度超出有效范围」：组件新增 `BD09MC_TO_BD09` 系数表、`bd09McToBd09()` 与 `isDegreeLatLng()`，`searchBaidu()` 与百度地图点击回调遇到越界坐标先按官方 MC2LL 公式还原为 BD-09 经纬度再走 `toInternal()` 转内部 GCJ-02；表单提交前增加 `Math.abs(lng) > 180 || Math.abs(lat) > 90` 兜底校验并切回「地图信息」Tab 提示；组件版本号升至 1.0.12；新增 1 个回归用例，应用级测试 159 个（671 assertions）；无数据库变更 |
| 1.0.16 | 2026-12-16 | 前端地点检索故障修复：腾讯新增可选配置项「腾讯 JS SK」（`tencent_js_sk`，加密存储，设置页腾讯面板填报，随渲染配置 `serviceSk` 下发），`TMap.service.Suggestion` 开启 WebServiceAPI 签名校验时通过 `servicesk` 参数携带 SK；腾讯/高德检索失败按厂商状态码映射为可操作中文提示（腾讯 111/110/199/190/311/120/121，高德 10009/10008/10001/10006/10002/10012/10003/10004），并兼容高德回调 result 为字符串或嵌套 origin 的错误结构；设置页补充腾讯 SK 与高德 JS Key / 安全密钥填写说明；组件版本号升至 1.0.13；新增 2 个回归用例，应用级测试 161 个（689 assertions）；新增配置项 `app_cmspro_maps_tencent_js_sk`（由应用设置页按需写入，无需手工建表） |
| 1.0.17 | 2026-12-16 | 修复前台「信息窗图片」不显示：附件管理上传/选择返回的是本站相对路径（如 `/uploads/...`），而信息窗图片白名单只放行 `http(s)://` 导致被过滤。组件新增 `safeImageUrl()` 放行 `http(s)` 与本站根路径（拒绝 `//` 协议相对地址与伪协议）；前台单点位详情卡片与 `MapController::show()` 服务端净化同步放行根路径；后台表单图片预览同步支持根路径；组件版本号升至 1.0.14；新增 4 个回归用例，应用级测试 164 个（699 assertions）；无数据库变更 |
| 1.0.18 | 2026-12-16 | 优化前台地图信息窗图片与布局：图片放入 `.cmspro-maps-info-media` 裁剪容器并强制最大高度 140px（CSS `!important` + 组件内联样式双保险，防止厂商地图 SDK 样式把长图撑满信息窗），`object-fit: cover` 保持比例；信息窗宽度固定 280px，标题独立样式，地址/联系人/电话/简介改为「标签 + 值」两列弹性布局，正文区最大高度 170px 内部滚动，跳转链接改为通栏按钮样式；单点位详情图片同步修正高度规则；组件版本号升至 1.0.15；应用级测试 164 个（706 assertions）；无数据库变更 |
| 1.0.19 | 2026-12-16 | 用户端「我的点位」补齐新增 / 编辑 / 删除入口：列表页新增关键词搜索、工具栏「新建点位」按钮与行内「编辑 / 删除」操作；新增用户端页面路由 `/user/cmspro/maps/markers/create` 与 `/user/cmspro/maps/markers/{id}/edit`（仅本人可编辑），新增用户端详情接口 `GET /user/cmspro/maps/api/markers/{id}`；新增 / 编辑页复用标注表单（地图信息 / 标注信息 Tab、地点搜索、地图选点、图标颜色等），接口指向用户端 API、不加载管理端权限脚本、不显示管理端附件上传/选择按钮（图片填地址即可）；后台标注表单参数化接口地址以支持两端复用，非 iframe 直接打开时取消 / 保存后回到列表页；抽取 `MarkerService::formOptions()` 与 `CategoryService::optionsWithCurrent()` 供后台与用户端共用；新增 `UserMarkerTest` 4 个回归用例，应用级测试 168 个（741 assertions）；无数据库变更 |
| 1.0.20 | 2026-12-16 | 用户端「我的点位」列表页移除顶部「说明」卡片，只保留搜索条件与点位列表，页面更紧凑；无数据库变更，组件版本号保持 1.0.15 |
| 1.0.21 | 2026-12-16 | 用户端与后台列表优化：用户端「我的点位」标注名称可点击在新标签页打开展示前台单点位页（路径前缀取设置项 `access_path`）；后台标注列表新增「添加人」列，后台新建显示「后台添加」，前台账号点位显示「前台：昵称（无昵称用用户名）」；应用设置页新增「基本设置」Tab 与「用户端开关」（`user_enabled`，默认开启）：开启后用户端菜单显示，关闭后同步将本应用 `terminal_type=user` 菜单置为禁用（`status=0`）并隐藏，用户端页面与接口由 `EnsureUserCenterEnabled` 中间件拦截返回 403 / 40301，重新开启后恢复菜单与访问；新增 2 个回归用例，应用级测试 170 个（765 assertions）；新增配置项 `app_cmspro_maps_user_enabled`（由应用设置页按需写入，无需手工建表），组件版本号保持 1.0.15 |
