# 地图应用 · 使用指南

> 版本：1.0.6 | 更新日期：2026-11-07
> 应用版本：1.0.6 | 应用 ID：`cmspro.maps`

> 本指南帮助使用者安装、配置、运行和验证地图应用。

---

## 一、应用概述

地图应用把腾讯、高德、百度三家合规地图封装成一套统一能力：后台管理位置标注与信息窗内容，前台提供可独立打开的展示页与可嵌入任意系统的 iframe 页面，并以 Service、钩子点、独立 JS 组件、Blade 片段和辅助函数对外提供扩展接口。可选开启服务端 Web API 代理，用于地理编码与逆地理编码。

适用场景：门店网点展示、服务点位地图、联系人信息窗、其他应用在自身页面内嵌入地图。

## 二、环境要求

| 项目 | 要求 |
|------|------|
| PHP | >= 8.3 |
| CmsPro | >= 5.0.0 |
| 数据库 | MySQL 5.7+ / MariaDB 10.3+ |
| Web 服务器 | Nginx / Apache，需支持 URL 重写 |
| 浏览器 | 支持 WebGL 的现代浏览器（百度 JavaScript API GL 在旧浏览器上会自动降级） |
| 网络 | 前台浏览器需可访问各厂商官方 SDK 域名；开启服务端代理时，服务器需可访问各厂商 Web API 域名 |

## 三、安装

### 3.1 通过后台应用市场安装

1. 进入后台「应用管理」，安装并启用「地图」应用。
2. 安装流程自动完成：创建 `app_cmspro_maps_markers`、`app_cmspro_maps_categories` 两张表、给标注表补 `category_id` 关联列、注册 16 个配置项、写入三终端菜单与 5 个权限。
3. 从 1.0.3 及更早版本升级时，`2026_11_07_000001` 迁移会把历史 `category` 名称去重导入分类表并回填 `category_id`；幂等，可重复执行，原 `category` 列保留为名称快照。MySQL / MariaDB 环境也可执行 `sql/V2026110701__create_app_cmspro_maps_categories_table.sql` 手工升级，脚本内含数据验证与回滚语句。
4. 系统自动把 `Assets/` 发布到 `public/apps/cmspro.maps/`，页面通过 `/apps/cmspro.maps/js/cmspro-maps.js` 引用组件。应用不会自行创建该目录，请勿手工删除。

### 3.2 验证安装

| 检查项 | 预期结果 |
|--------|---------|
| 数据库表 | 存在 `app_cmspro_maps_markers` 与 `app_cmspro_maps_categories` 两张表，字段与表均带备注 |
| 标注关联列 | `app_cmspro_maps_markers.category_id` 存在；历史分类名已导入分类表并回填该列 |
| `apps` 表 `path` 字段 | 为相对路径 `app/Apps/CmsproMaps` |
| 配置分组 | 存在 `app_cmspro_maps_basic` 与 `app_cmspro_maps_server` 两组 |
| 后台菜单 | 出现「地图 → 标注管理 / 地图预览 / 应用设置」 |
| 前台页面 | `/cmspro-maps` 可打开，未配置密钥时显示友好提示 |

### 3.3 升级（1.0.4 / 1.0.5 / 1.0.6 必读）

> 1.0.6 是纯前端与厂商适配修复，**不涉及数据库变更与新增迁移**。但升级后必须重新发布 `Assets/` 并强制刷新浏览器（Ctrl+F5）或清理 CDN 缓存；否则浏览器仍运行旧版 `cmspro-maps.js`，百度地图会继续提示「SDK 未就绪」。可在浏览器控制台执行 `CmsproMaps.version` 确认，应返回 `1.0.6`。详见第六章常见问题。

**只覆盖应用代码文件不会自动建表。** 1.0.4 新增迁移 `2026_11_07_000001_create_app_cmspro_maps_categories_table.php`（分类表、`category_id` 关联列、存量分类导入），该迁移由 `Install::install()` / `Install::upgrade()` 触发；只有后台「应用管理 → 地图 → 升级」才会调用 `upgrade()` 并同步 `apps.version` 与 manifest 快照。

若代码已更新但未走升级流程，打开标注管理会报：

```text
SQLSTATE[42S02]: Table 'cmspro.app_cmspro_maps_categories' doesn't exist
```

此时 `apps.version` 通常仍停留在旧版本（如 1.0.0），`migrations` 表也缺少该迁移记录。**推荐修复**：在后台执行一次应用升级。

等价手工修复（任选其一，均幂等，不改既有标注数据与已加密的密钥值）：

1. 执行随包提供的 `sql/V2026110701__create_app_cmspro_maps_categories_table.sql`，文件内含数据验证语句与回滚方案；
2. 在 `code/` 目录执行：`php artisan tinker --execute="(new \App\Apps\CmsproMaps\Install())->install();"`

数据验证（MySQL）：

```sql
SELECT (SELECT COUNT(*) FROM `app_cmspro_maps_categories`) AS category_count,
       (SELECT COUNT(*) FROM `app_cmspro_maps_markers`
         WHERE `category` <> '' AND `category_id` IS NULL) AS unlinked_count;
```

`unlinked_count` 应为 0（超长历史分类名被有意跳过的情况除外）。

## 四、密钥申请与配置（必读）

**本应用代码不内置、不预置任何可用密钥。** 三家密钥必须由使用者分别到对应开放平台自行申请，再填入应用设置。配置项默认值均为空，可视为占位符：`请到 XX 开放平台自行申请密钥并替换此占位符`。

### 4.1 申请入口与 Key 类型

| 厂商 | 控制台入口 | 前端 SDK 所需 | 服务端 Web API 所需 | 备注 |
|------|-----------|--------------|--------------------|------|
| 腾讯地图 | 腾讯位置服务 [lbs.qq.com](https://lbs.qq.com) → 控制台 → 应用管理 → 创建应用 → 添加 Key | Web 端 JavaScript GL 类型的 Key | 同一 Key 勾选「WebServiceAPI」 | 前端 Key 与服务端 Key 可以是同一个，也可以分开申请 |
| 高德地图 | 高德开放平台 [lbs.amap.com](https://lbs.amap.com) → 控制台 → 应用管理 → 创建新应用 → 添加 Key | 「Web端 (JS API)」类型的 Key，同时会生成 `securityJsCode` 安全密钥 | 「Web服务」类型的 Key | JS API 2.0 自 2021-12-02 起强制要求安全密钥，不填会报 `INVALID_USER_SCODE` |
| 百度地图 | 百度地图开放平台 [lbsyun.baidu.com](https://lbsyun.baidu.com) → 控制台 → 应用管理 → 创建应用 | 「浏览器端」类型的 AK，并开启 JavaScript GL | 「服务端」类型的 AK，并开启逆地理编码权限 | 应用需设置 Referer 白名单（浏览器端）或 IP 白名单（服务端） |

### 4.2 替换占位符的步骤

1. 打开后台「地图 → 应用设置」。
2. 在「默认地图厂商」中选择本次要使用的厂商（腾讯 / 高德 / 百度）。
3. 在对应厂商的**文本框**中粘贴申请到的密钥（文本框会直接显示已配置的密钥，输入新值即覆盖）：
   - 腾讯：填写「腾讯 JS Key」；
   - 高德：填写「高德 JS Key」与「高德安全密钥」两项；
   - 百度：填写「百度 JS AK」。
4. 如需服务端代理：打开「启用代理」开关，并填写对应厂商的「Web 服务」类型密钥。设置页共三个开关：「允许 iframe 嵌入」「启用服务端代理」「记录钩子日志」，请按实际需要开启。
5. 点击「保存设置」。密钥会经 Laravel `Crypt` 加密后写入 `config_items`；再次打开设置页时，文本框会解密后**明文回显**已配置的密钥，不做脱敏。清空某个文本框并保存即删除该密钥。保存后应用会清除配置缓存，并执行 `route:clear` 与 `config:clear`，使厂商切换与前台访问路径立即生效。

### 4.3 前端密钥的安全建议

- 前端 JS SDK 的 Key 必须以明文出现在浏览器中，这是三家 SDK 的加载方式，无法完全避免被查看。
- 设置页按开发文档 12A.5 明文回显已配置的密钥（数据库仍加密存储）。请收紧「地图-设置管理」权限，仅授予必要的管理员，避免共用账号、浏览器缓存或运维截图造成泄露。
- 密钥请统一通过「地图 → 应用设置」维护。系统通用配置页（`/admin/config`）直接读写 `config_items.value` 且不解密，在那里查看或保存会得到 `eyJpdiI6...` 密文，请勿在该页面改动本应用的密钥项。
- 个人与内部使用：务必在各平台控制台配置 **Referer 域名白名单**，只允许本站域名调用，防止 Key 被第三方站点盗用。
- 商业与生产使用：建议把 Web 服务类调用收敛到后端代理；高德安全密钥推荐通过 `serviceHost` 由后端转发，不要在前端明文暴露。
- 更换服务器 `APP_KEY` 会导致已加密密钥无法解密，非必要不要更换；确需更换时使用框架提供的 `key-migrate:export` / `key-migrate:import` 命令重加密。

### 4.4 合规红线

- 仅允许腾讯、高德、百度三家具备国内地图服务资质的底图源，禁止接入 Google Maps、Apple Maps、Bing 海外版、OpenStreetMap 境外瓦片、Mapbox 等来源。
- 不得自行绘制或改绘国界、中国台湾地区及南海诸岛等领土要素；不得标注军事禁区、涉密单位或未公开的敏感坐标。
- 批量点位数据需遵守《个人信息保护法》：不得收集、存储或公开他人位置数据；涉及个人行踪的坐标仅保存在本地私有存储中。
- 地图页面与接口的坐标统一采用 GCJ-02（国测局坐标）；百度底图在输出前自动转换为 BD-09。

### 4.5 与开发规范的一处例外说明（验收备案）

以下一项与《CMSPRO-UI 开发规范》的通用条款存在差异，属于地图类应用的**有意识设计选择**，已在六维度验收中登记为例外，保留现状不做整改。部署前请确认已理解并接受对应风险。

| 编号 | 通用规范条款 | 本应用做法 | 例外理由 | 风险与约束 |
|------|-------------|-----------|---------|-----------|
| A02 | 所有 JS / CSS 资源必须完全本地化，禁止第三方外部链接 | 应用自有资源 `cmspro-maps.js` / `cmspro-maps.css` 随 `Assets/` 本地发布；三家地图**官方 JS SDK** 仍由 `MapProvider::sdkUrl()` 从官方域名动态加载（`map.qq.com`、`webapi.amap.com`、`api.map.baidu.com`） | 地图 SDK 由厂商按 Key 动态下发并伴随瓦片、版本与热更新，本地镜像会失效、破坏厂商授权与鉴权链路，且不存在可同时覆盖三家的合规离线包 | 浏览器必须可访问所选厂商官方域名；SDK 不可用时显示骨架屏与 Toast 提示，不会白屏。只允许三家官方域名，禁止任何境外或第三方瓦片源 |

该例外不改变「代码不内置任何可用密钥」这一底线。密钥申请、Referer 白名单与加密存储要求见 4.1～4.3。该例外项在后续复验时应作为已知项跳过，不再重复计为缺陷。

原验收问题 A06「密钥字段不回显明文」已于 1.0.2 按开发文档 12A.5 整改：设置页改用文本框直接明文回显已配置值，清空文本框并保存即删除该密钥，落库仍使用 `Crypt` 加密。明文回显带来的账号管控要求见 4.3。

## 五、功能验证

### 5.1 后台管理端

| 页面 URL | 验证要点 |
|----------|---------|
| `/admin/cmspro/maps/markers` | 列表分页、搜索、批量删除、按钮权限控制；点击「标注名称」在新标签页打开 `/{前台路径前缀}/{标注ID}`，前缀跟随「应用设置」的「前台路径前缀」，禁用点位前台不显示信息窗 |
| `/admin/cmspro/maps/markers` 搜索区 | 分类改为下拉（默认「全部」），选项来自分类表；同一行最右侧「分类管理」按钮打开弹窗，可对分类增删改查；关闭弹窗后下拉与列表自动刷新 |
| `/admin/cmspro/maps/categories` | 分类管理弹窗页（由按钮以 iframe 打开）：关键词搜索、新增 / 编辑 / 删除、启用状态与关联标注数；改名同步已关联标注，仍被引用时不允许删除 |
| `/admin/cmspro/maps/markers/create` | 新增标注；分类改为下拉选择（提交分类 ID）；标注图标、标注颜色均为下拉选择，颜色旁有实时色块预览；可在地图选点区单击回填经纬度 |
| `/admin/cmspro/maps/markers/{id}/edit` | 编辑已有标注，表单自动回填并选中当前分类、图标与颜色；分类已停用或图标 / 颜色为历史自定义值时，仍保留为「（已停用）」「自定义」选项，避免误清空 |
| `/admin/cmspro/maps/markers/preview` | 按当前厂商渲染全部启用点位与信息窗 |
| `/admin/cmspro/maps/settings` | 厂商切换、密钥填写、默认视图与代理开关 |

### 5.2 用户中心端

| 页面 URL | 验证要点 |
|----------|---------|
| `/user/cmspro/maps/markers` | 登录用户仅可见 `user_id` 归属本人的点位 |

### 5.3 前台展示端

| 页面 URL | 验证要点 |
|----------|---------|
| `/cmspro-maps` | 独立展示页，渲染全部启用点位 |
| `/cmspro-maps/{id}` | 只渲染指定点位 |
| `/cmspro-maps/embed?ids=1,2` | 精简嵌入页，可放入任意系统的 iframe |

嵌入页支持参数：`ids`（逗号分隔的点位 ID）、`category`、`provider`、`source_app`、`source_key`、`lng`、`lat`、`zoom`。`category` 自 1.0.4 起同时接受分类 ID 与分类名称，无法解析时按名称快照回退，旧链接无需改动。关闭「允许 iframe 嵌入」后，嵌入页返回 404 与说明页。

### 5.4 前台公开 API

| 方法 | URL | 说明 |
|------|-----|------|
| GET | `/api/cmspro/maps/markers` | 返回启用点位，支持 `ids` / `category`（分类 ID 或名称）/ `source_app` / `source_key` / `limit` |
| GET | `/api/cmspro/maps/geocode` | 正向地理编码，参数 `address` / `region` / `provider` |
| GET | `/api/cmspro/maps/regeocode` | 逆地理编码，参数 `lng` / `lat` / `provider` |

接口限流为 `throttle:60,1`。错误码：`40001` 参数或厂商非法，`40002` 未启用代理或未配置服务端密钥，`50201` 外部服务不可用，`50202` 厂商返回业务错误。

## 六、常见问题

**问：页面一直显示「未配置地图密钥」？**
答：确认所选厂商对应的前端密钥已填写并保存；切换厂商后必须填写该厂商自己的密钥。

**问：高德地图空白并报 `INVALID_USER_SCODE`？**
答：缺少 `securityJsCode`。到高德控制台复制安全密钥，填入「高德安全密钥」后保存。

**问：百度地图标注位置整体偏移？**
答：确认点位录入的是 GCJ-02 坐标。应用会自动把 GCJ-02 转成 BD-09，若直接录入百度坐标会产生二次偏移。

**问：服务端代理返回 40002？**
答：检查「启用代理」开关是否打开，以及对应厂商的服务端密钥是否为「Web 服务」类型并已开通相应接口权限。

**问：地图容器高度塌陷？**
答：容器必须有固定高度。页面内使用内联 `height`，组件样式已设置 `min-height: 240px`；flex 布局下需显式给容器赋值。

**问：升级后旧文件残留？**
答：1.0.0 开发期曾把前台视图从 `Views/Home/` 平铺迁入 `Views/Home/maps/`。升级到 1.0.1 时，`Install::upgrade()` 会按 `fromVersion` 执行废弃文件清单，显式删除 `Views/Home/index.blade.php`、`Views/Home/embed.blade.php`、`Views/Home/closed.blade.php` 三个旧文件，避免残留被视图查找命中。

**问：升级到 1.0.4 后，原先手填的分类还在吗？**
答：在。升级迁移会把历史 `category` 名称去重导入 `app_cmspro_maps_categories` 并回填 `category_id`，原有按名称筛选的前台链接与接口继续有效。导入幂等，重复升级不会产生重复分类。

**问：分类改名或删除后，已录入的标注会怎样？**
答：改名会在事务内同步刷新所有关联标注的分类名称快照，前台展示与筛选立即可用；仍被标注引用的分类不能删除，弹窗会提示引用数量，需先把这些标注调整到其他分类。

**问：分类设为「禁用」后还能编辑旧标注吗？**
答：可以。禁用分类不再出现在新增表单的下拉中，但编辑引用该分类的旧标注时会保留为「（已停用）」选项并选中，保存不会丢失分类。

**问：1.0.5 之后图标和颜色还能随便填文本吗？**
答：不能也不需要。后台表单已改为下拉选择：图标提供水滴（默认）、圆形、方形、菱形、星形五种形状，颜色提供蓝、绿、橙红、金黄、灰、经典蓝六个语义色，选择时右侧色块与色值即时预览。历史升级前手填的任意值会作为「自定义图标 / 自定义颜色」选项保留并选中，编辑旧标注不会被静默改写；地图上的点位会按所选形状与颜色实时渲染。

**问：打开标注管理报 `Table 'app_cmspro_maps_categories' doesn't exist`？**
答：代码已更新但数据库未执行升级迁移，见 3.3 节。在后台执行一次应用升级即可；也可手工执行随包 SQL 脚本或 `Install::install()`，两者均幂等，不会覆盖已有数据。

**问：使用百度地图时一直提示「地图加载失败：SDK 未就绪」，但 `https://api.map.baidu.com/api?...` 能返回脚本、控制台也没有报错？**
答：这是百度 JavaScript API GL v1.0 的异步加载特性，1.0.6 已修复。不带 `callback` 时，百度 `/api` 返回的是包含 `document.write('<script src=".../getscript">')` 的引导脚本；应用通过动态创建 `<script>` 异步加载，此时浏览器会忽略引导脚本中的写文档流操作，真正的 SDK 从未被插入，`window.BMapGL` 也不存在，于是组件判定「SDK 未就绪」，且往往没有明显报错。

1.0.6 起 `MapProvider::sdkUrl()` 为百度地址补上官方 `callback=__cmsproMapsBaiduReady`。带回调时百度引导脚本改用 `document.createElement('script')` + `appendChild` 加载 `/getscript`，并在就绪后调用该回调；前端组件在插入脚本前注册全局回调、忽略引导脚本自身的 `onload`（此时 `BMapGL` 只是空占位对象，直接用会报 `api.Map is not a constructor`）、按 `BMapGL.Map` 构造器判定真正就绪，并提供 15 秒超时兜底与失败重试。腾讯与高德仍按各自 `onload` 结算。扩展应用若直接传入旧版百度地址，组件也会自动补齐 `callback`。

升级到 1.0.6 后请依次确认：

1. 在后台执行一次应用升级或重新发布应用资源，使 `public/apps/cmspro.maps/js/cmspro-maps.js` 更新；浏览器控制台执行 `CmsproMaps.version` 应返回 `1.0.6`；
2. 强制刷新页面（Ctrl+F5）或清理 CDN 缓存，避免浏览器继续使用旧脚本；
3. 百度控制台的浏览器端 AK 已开启 JavaScript GL，且 Referer 白名单包含当前域名；
4. 网络面板中 `/api?...&callback=__cmsproMapsBaiduReady` 与随后触发的 `/getscript?...` 均返回 200。

若仍提示超时，通常是网络无法访问 `api.map.baidu.com` 或 AK 白名单拦截，不属于加载逻辑问题。

## 七、卸载验证

| 检查项 | 预期结果 |
|--------|---------|
| 数据表 | `app_cmspro_maps_categories` 被 `down()` 删除、`app_cmspro_maps_markers.category_id` 列被移除，随后 `app_cmspro_maps_markers` 表被删除 |
| `migrations` 表 | 本应用迁移记录被清理 |
| 配置项与配置组 | 全部删除 |
| 菜单与权限 | 由系统卸载流程删除 |
| `public/apps/cmspro.maps/` | 由系统移除资源链接 |

## 八、目录结构

```
CmsproMaps/
├── manifest.json                 # 应用声明（菜单、配置、权限、路由占用）
├── ServiceProvider.php           # 路由 / 视图 / 配置 / 钩子注册
├── Install.php                   # 迁移兜底、配置三向同步、卸载回滚
├── Hooks.php                     # 应用自身监听的钩子
├── helpers.php                   # 辅助函数
├── Config/maps.php               # 默认配置
├── Routes/                       # admin / user / home / home-api
├── Controllers/                  # Admin / User / Home / HomeApi
├── Services/                     # 渲染、标注、分类、配置、代理、坐标、厂商适配
├── Models/                       # MapMarker 标注模型、MapCategory 分类模型
├── Migrations/                   # 幂等迁移（标注表、分类表与关联列）
├── sql/                          # MySQL / MariaDB 升级 SQL（含验证与回滚）
├── Http/Middleware/              # ForceJsonResponse 强制 JSON 响应
├── Views/                        # Admin（markers / categories / settings）/ User / Home/maps / Components
├── Assets/js/cmspro-maps.js      # 统一前端组件（骨架屏 / Toast）
├── Assets/css/cmspro-maps.css    # 统一样式（Design Token）
├── Tests/                        # 应用级测试（含验收回归、分类回归）
├── .exportignore                 # 发布排除清单
└── doc/                          # 三类应用文档
```

## 九、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-11-06 | 初始版本 |
| 1.0.1 | 2026-11-06 | 六维度验收整改：设置白名单与分组解析、全端权限校验、强制 JSON 中间件、分页 `per_page`、缓存清理、升级废弃清单、`.exportignore`、交互与可访问性整改、13 个回归用例；A02 / A06 备案为例外（见 4.5） |
| 1.0.2 | 2026-11-07 | 设置页密钥输入框改为文本框并明文回显已配置值，撤销 A06 例外；清空文本框并保存即删除密钥，落库仍加密；新增 7 个回归用例，应用级测试增至 85 个 |
| 1.0.3 | 2026-11-07 | 后台标注列表的「标注名称」改为可点击链接，在新标签页打开 `/{前台路径前缀}/{标注ID}`；前缀跟随应用设置，名称与 URL 均做 HTML 转义；新增 5 个回归用例，应用级测试增至 90 个 |
| 1.0.4 | 2026-11-07 | 分类实体化：新建分类表与 `category_id` 关联列、存量分类自动导入、改名同步名称快照与删除引用拦截、筛选参数兼容分类 ID 与名称；后台标注列表搜索行新增「分类管理」弹窗入口，搜索条件与标注表单的分类输入改为下拉；关闭弹窗联动刷新下拉与列表，停用分类编辑不丢分类；提供 SQL 升级脚本与回滚方案；新增 23 个回归用例，应用级测试增至 113 个（360 assertions） |
| 1.0.5 | 2026-11-07 | 标注表单「图标 / 颜色」由文本输入改为下拉选择：图标 5 种形状、颜色 6 个语义色，颜色旁实时色块预览；两个字段拆为独立表单行，固定标签宽度与控件留白、清除浮动，修复标签文字被输入框遮挡；历史自定义值保留为选项；前端组件按点位 `icon` / `color` 动态生成标记，三家 SDK 分别适配；新增 8 个回归用例，应用级测试增至 121 个（404 assertions） |
| 1.0.6 | 2026-11-07 | 修复百度地图 GL v1.0 异步加载导致的「SDK 未就绪」：`sdkUrl()` 带官方 `callback` 参数，百度引导脚本改用 `appendChild` 加载真正 SDK；前端注册全局回调、忽略引导脚本 `onload`、按 `BMapGL.Map` 判定真正就绪、15 秒超时兜底与失败重试，扩展应用传入旧版地址时自动补齐回调；新增 6 个回归用例，应用级测试增至 127 个（424 assertions）；本版本无数据库变更，升级后需重新发布资源并强制刷新浏览器 |
