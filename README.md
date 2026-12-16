# 地图 应用文档

| 项目 | 内容 |
|------|------|
| 应用 ID | `cmspro.maps` |
| 文档版本 | 1.0.21 |
| 应用版本 | 1.0.21 |
| 依赖 | PHP >= 8.3、CmsPro >= 5.0.0 |
| 官方地址 | https://www.cmspro.cn/apps/cmspro.maps |

## 应用概述

地图应用把腾讯、高德、百度三家合规地图封装成统一能力，形成「密钥配置 → 标注录入 → 独立展示 / 嵌入 → 对外扩展」的完整闭环：

- 后台管理位置标注与信息窗内容，支持地图点选回填经纬度；
- 前台提供独立展示页、单点位页与 iframe 嵌入页，单点位页直接展示标注详情；
- 用户中心端按 `user_id` 隔离，只展示本人点位；
- 可选开启服务端 Web API 代理，提供地理编码与逆地理编码；
- 通过 Service、钩子点、独立 JS 组件、Blade 片段、辅助函数与嵌入 URL 供任意应用复用。

应用代码不内置任何地图密钥。使用者需到三家开放平台自行申请，并在「地图 → 应用设置」中填写；敏感密钥使用 Laravel `Crypt` 加密存储。仅允许腾讯、高德、百度三家合规底图源。

> 升级提示：覆盖应用文件后必须在后台「应用管理 → 地图 → 升级」执行一次升级，新增迁移才会建表；仅覆盖代码会出现分类表不存在的错误，详见[使用指南](./doc/CmsPro-地图应用-使用指南.md) 3.3 节。1.0.6 / 1.0.7 / 1.0.8 均为纯前端与厂商适配修复，不涉及数据库变更，但升级后需重新发布 `Assets/` 并强制刷新浏览器（Ctrl+F5），避免旧 `cmspro-maps.js` / `cmspro-maps.css` 被缓存。

## 应用截图

> 截图来源：[官方应用页 · cmspro.maps](https://www.cmspro.cn/apps/cmspro.maps)（官网标注 v1.0.7）。每次发布与更新必须核对本节截图与官网「应用截图」是否一致，不一致时以官网为准同步更新。

![应用截图 1](https://www.cmspro.cn/uploads/appstore/2026/11/07/58z7FBGXFMP4W9ljvHiVfb3Uquc8O3ftR985ZV8q.png)

![应用截图 2](https://www.cmspro.cn/uploads/appstore/2026/11/07/4Q3OyYhDDOUsIzjAEkGLk4uILjrJTmBLJM7ef3yd.png)

![应用截图 3](https://www.cmspro.cn/uploads/appstore/2026/11/07/UddKFR2HtPf9pcgpoX0xaPzb18B28Y7vEr0fWrIa.png)

![应用截图 4](https://www.cmspro.cn/uploads/appstore/2026/11/07/WBy77tMmXLVguuxNfOyu8t3jmN5drFCGmFj97ucD.png)

![应用截图 5](https://www.cmspro.cn/uploads/appstore/2026/11/07/HpKiTQFumwLqT9wLjR7dFz33RIuliZgceaQMxj69.png)

## 目录结构

```
CmsproMaps/
├── manifest.json          # 应用声明：菜单、配置组、权限、前台路由占用
├── ServiceProvider.php    # 三终端路由、视图命名空间、配置合并、单例绑定
├── Install.php            # 迁移兜底、配置三向同步、卸载回滚
├── Hooks.php              # 应用自身监听的扩展钩子
├── helpers.php            # 辅助函数（配置、URL、渲染、嵌入、应用启用判断）
├── Config/maps.php        # 默认配置（密钥默认值为空）
├── Routes/                # admin / user / home / home-api 四端路由
├── Controllers/           # Admin / User / Home / HomeApi 控制器
├── Services/              # MapService、MarkerService、CategoryService、SettingService、
│                          # GeocodeService、CoordinateConverter、MapProvider
├── Models/                # MapMarker 标注模型、MapCategory 分类模型，时间统一 Y-m-d H:i:s
├── Migrations/            # 幂等迁移：标注表、分类表与 category_id 关联列
├── sql/                   # MySQL / MariaDB 升级 SQL（含数据验证与回滚）
├── Views/                 # Admin（markers / categories / settings）/ User / Home / Components
├── Assets/                # js/cmspro-maps.js 统一组件、css 统一样式
├── Http/Middleware/       # ForceJsonResponse：API 分组强制 JSON 响应
├── Views/Home/maps/       # 前台视图按功能模块分目录
├── Tests/                 # 应用级测试（单元、功能、页面渲染、扩展钩子、验收回归、分类回归、
│                          # SDK 加载回归、单点位详情回归）
├── .exportignore          # 发布排除清单（.git/、Tests/、运行产物）
└── doc/                   # 三类应用文档
```

## 应用文档

- [特性清单](./doc/CmsPro-地图应用-特性清单.md)：框架特性与实现位置对照
- [使用指南](./doc/CmsPro-地图应用-使用指南.md)：安装、三家密钥申请与替换、功能验证、合规须知
- [扩展指南](./doc/CmsPro-地图应用-扩展指南.md)：Service 方法签名、钩子点、JS 组件、Blade 片段、嵌入 URL

## 验证

在框架根目录 `code/` 下执行：

```bash
# 应用级测试：138 passed（466 assertions）
php artisan test app/Apps/CmsproMaps/Tests

# 框架全量回归：341 passed（1052 assertions）
php artisan test
```

运行测试一律使用 `php artisan test`，禁止 `phpunit --no-configuration`。应用测试放在应用内 `Tests/`，由根目录 `.exportignore` 排除，不进入发布包。

## 合规例外

三家官方 JS SDK 采用在线加载，与「资源完全本地化」通用条款存在差异，属有意识设计选择，已在[使用指南](./doc/CmsPro-地图应用-使用指南.md) 4.5 节备案理由与风险。原 A06「密钥不回显」例外已于 1.0.2 按规范整改：设置页改为文本框明文回显，落库仍加密。

## 变更记录

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-11-06 | 初始版本 |
| 1.0.1 | 2026-11-06 | 六维度验收整改与回归测试、文档同步；详见特性清单第十二、十三章 |
| 1.0.2 | 2026-11-07 | 设置页密钥改为文本框明文回显，撤销 A06 例外；新增 7 个回归用例 |
| 1.0.3 | 2026-11-07 | 后台标注列表名称链接到前台单点位页；新增 5 个回归用例 |
| 1.0.4 | 2026-11-07 | 分类实体化与分类管理弹窗：新建分类表与关联列、存量自动导入、改名同步 / 删除拦截、筛选 ID 与名称兼容；搜索与表单改分类下拉、弹窗关闭联动刷新；提供 SQL 升级脚本；新增 23 个回归用例 |
| 1.0.5 | 2026-11-07 | 标注表单「图标 / 颜色」改为下拉选择（含实时色块预览与历史自定义值兼容），拆分为独立表单行并修复标签文字被输入框遮挡；前端组件按点位图标与颜色动态生成标记；新增 8 个回归用例 |
| 1.0.6 | 2026-11-07 | 修复百度地图 GL v1.0 异步加载导致的「SDK 未就绪」：SDK 地址带官方 `callback`、前端按回调判定就绪并做超时兜底、就绪判定避开引导脚本的空占位对象、扩展方旧地址自动补参数；新增 6 个回归用例 |
| 1.0.7 | 2026-11-07 | 单点位页直接展示标注详情卡片（字段与信息窗一致、文本转义与 http(s) 协议白名单），地图以该点位为中心并自动打开信息窗（三家 SDK 分别适配），标注不存在 / 停用时显示友好提示；新增 11 个回归用例，应用级测试增至 138 个（466 assertions） |
| 1.0.8 | 2026-11-07 | 应用设置页改为「地图厂商 / 默认视图 / 服务端 Web API 代理」三个 Tab 分组，共用同一表单与保存按钮；应用图标重绘 |
| 1.0.9 | 2026-12-16 | 设置页「地图厂商」Tab 只显示当前默认厂商的密钥表单：首屏按已保存的默认厂商高亮对应面板（未配置时回退腾讯），切换「默认厂商」下拉即时切换；其他厂商面板隐藏但仍在表单内，已填密钥随保存原样保留。新增 5 个回归用例，应用级测试 143 个（498 assertions）；无数据库变更 |
| 1.0.10 | 2026-12-16 | 标注表单：分类 / 经度 / 纬度合并为同一行显示；地图选点上方新增关键词搜索框，经服务端地理编码代理检索并回填经纬度、在地图上定位（组件 `pick()` 返回上下文新增 `locate(lng, lat)`）；新增 5 个回归用例，应用级测试 148 个（534 assertions）；无数据库变更 |
| 1.0.11 | 2026-12-16 | 标注表单拆分为「地图信息」「标注信息」两个 Tab：地图信息 Tab 内经度 / 纬度同行 → 地点搜索 → 地图选点，其余字段归入标注信息 Tab；地点搜索改走所选厂商前端 JS SDK 的地点检索（腾讯 `TMap.service.Suggestion` / 高德 `AMap.PlaceSearch` / 百度 `BMapGL.LocalSearch`），不再依赖服务端 Web API 代理与服务端密钥；腾讯 SDK 地址增加 `libraries=service`；组件 `pick()` 上下文新增 `search(keyword)`；更新 `MarkerFormSearchTest` 为 6 个回归用例，应用级测试 149 个（594 assertions）；无数据库变更 |
| 1.0.12 | 2026-12-16 | 标注表单「信息窗图片」新增上传功能：地址输入框右侧「上传图片」按钮调用系统附件上传接口（`/api/admin/attachments/upload`）并回填地址，下方缩略图预览与「移除」按钮，手动输入 http(s) 地址同样实时预览；新增 `MarkerFormImageUploadTest` 4 个回归用例，应用级测试 153 个（628 assertions）；无数据库变更 |
| 1.0.13 | 2026-12-16 | 修复设置页「地图厂商」Tab 的「默认厂商」下拉被容器裁剪遮挡：`.settings-tab` 由 `overflow: hidden` 改为 `overflow: visible`（顶部圆角改由标题栏补齐），下拉所在表单项加 `.provider-select-item`（`z-index: 30`）并把下拉列表层级抬到 `9999`；标注表单 Tab 容器 `.cmspro-maps-tab` 同步改为 `overflow: visible`，避免同类下拉被裁剪；新增 2 个回归用例，应用级测试 155 个（638 assertions）；无数据库变更 |
| 1.0.14 | 2026-12-16 | 标注表单「信息窗图片」在「上传图片」右侧新增「选择图片」按钮（`#btnPickImage`）：复用框架附件管理选择器（`/admin/attachment?picker=1`），选中附件后经 `sessionStorage.selectedAttachmentUrl` 回传地址并刷新预览；新增 3 个回归用例，应用级测试 158 个（661 assertions）；无数据库变更 |
| 1.0.15 | 2026-12-16 | 修复保存标注报「经度超出有效范围」：百度 GL 部分版本 LocalSearch 返回 BD09MC 墨卡托米制坐标（如 `12618828.238460, 2645262.284207`），组件新增 `bd09McToBd09()` 按百度官方 MC2LL 系数表还原为 BD-09 经纬度后再转内部 GCJ-02；地图点击坐标越界时同样兜底还原；表单提交前增加经纬度范围校验并切回「地图信息」Tab 提示；组件版本号升至 1.0.12；新增 1 个回归用例，应用级测试 159 个（671 assertions）；无数据库变更 |
| 1.0.16 | 2026-12-16 | 前端地点检索故障修复：腾讯新增可选配置项「腾讯 JS SK」（`tencent_js_sk`，加密存储，设置页腾讯面板填报，随渲染配置 `serviceSk` 下发），`TMap.service.Suggestion` 开启 WebServiceAPI 签名校验时通过 `servicesk` 参数携带 SK；腾讯/高德检索失败按厂商状态码映射为可操作中文提示（腾讯 111/110/199/190/311/120/121，高德 10009/10008/10001/10006/10002/10012/10003/10004），并兼容高德回调 result 为字符串或嵌套 origin 的错误结构；设置页补充腾讯 SK 与高德 JS Key / 安全密钥填写说明；组件版本号升至 1.0.13；新增 2 个回归用例，应用级测试 161 个（689 assertions）；新增配置项 `app_cmspro_maps_tencent_js_sk`（由应用设置页按需写入，无需手工建表） |
| 1.0.17 | 2026-12-16 | 修复前台「信息窗图片」不显示：附件管理上传/选择返回的是本站相对路径（如 `/uploads/...`），而信息窗图片白名单只放行 `http(s)://` 导致被过滤。组件新增 `safeImageUrl()` 放行 `http(s)` 与本站根路径（拒绝 `//` 协议相对地址与伪协议）；前台单点位详情卡片与 `MapController::show()` 服务端净化同步放行根路径；后台表单图片预览同步支持根路径；组件版本号升至 1.0.14；新增 4 个回归用例，应用级测试 164 个（699 assertions）；无数据库变更 |
| 1.0.18 | 2026-12-16 | 优化前台地图信息窗图片与布局：图片放入 `.cmspro-maps-info-media` 裁剪容器并强制最大高度 140px（CSS `!important` + 组件内联样式双保险，防止厂商地图 SDK 样式把长图撑满信息窗），`object-fit: cover` 保持比例；信息窗宽度固定 280px，标题独立样式，地址/联系人/电话/简介改为「标签 + 值」两列弹性布局，正文区最大高度 170px 内部滚动，跳转链接改为通栏按钮样式；单点位详情图片同步修正高度规则；组件版本号升至 1.0.15；应用级测试 164 个（706 assertions）；无数据库变更 |
| 1.0.19 | 2026-12-16 | 用户端「我的点位」补齐新增 / 编辑 / 删除入口：列表页新增关键词搜索、工具栏「新建点位」按钮与行内「编辑 / 删除」操作；新增用户端页面路由 `/user/cmspro/maps/markers/create` 与 `/user/cmspro/maps/markers/{id}/edit`（仅本人可编辑），新增用户端详情接口 `GET /user/cmspro/maps/api/markers/{id}`；新增 / 编辑页复用标注表单（地图信息 / 标注信息 Tab、地点搜索、地图选点、图标颜色等），接口指向用户端 API、不加载管理端权限脚本、不显示管理端附件上传/选择按钮（图片填地址即可）；后台标注表单参数化接口地址以支持两端复用，非 iframe 直接打开时取消 / 保存后回到列表页；抽取 `MarkerService::formOptions()` 与 `CategoryService::optionsWithCurrent()` 供后台与用户端共用；新增 `UserMarkerTest` 4 个回归用例，应用级测试 168 个（741 assertions）；无数据库变更 |
| 1.0.20 | 2026-12-16 | 用户端「我的点位」列表页移除顶部「说明」卡片，只保留搜索条件与点位列表，页面更紧凑；无数据库变更，组件版本号保持 1.0.15 |
| 1.0.21 | 2026-12-16 | 用户端与后台列表优化：用户端「我的点位」标注名称可点击在新标签页打开展示前台单点位页（路径前缀取设置项 `access_path`）；后台标注列表新增「添加人」列，后台新建显示「后台添加」，前台账号点位显示「前台：昵称（无昵称用用户名）」；应用设置页新增「基本设置」Tab 与「用户端开关」（`user_enabled`，默认开启）：开启后用户端菜单显示，关闭后同步将本应用 `terminal_type=user` 菜单置为禁用（`status=0`）并隐藏，用户端页面与接口由 `EnsureUserCenterEnabled` 中间件拦截返回 403 / 40301，重新开启后恢复菜单与访问；新增 2 个回归用例，应用级测试 170 个（765 assertions）；新增配置项 `app_cmspro_maps_user_enabled`（由应用设置页按需写入，无需手工建表），组件版本号保持 1.0.15 |
