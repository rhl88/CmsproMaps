# 地图应用 · 使用指南

> 版本：1.0.1 | 更新日期：2026-11-06
> 应用版本：1.0.1 | 应用 ID：`cmspro.maps`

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
2. 安装流程自动完成：创建 `app_cmspro_maps_markers` 表、注册 16 个配置项、写入三终端菜单与 5 个权限。
3. 系统自动把 `Assets/` 发布到 `public/apps/cmspro.maps/`，页面通过 `/apps/cmspro.maps/js/cmspro-maps.js` 引用组件。应用不会自行创建该目录，请勿手工删除。

### 3.2 验证安装

| 检查项 | 预期结果 |
|--------|---------|
| 数据库表 | 存在 `app_cmspro_maps_markers`，字段与表均带备注 |
| `apps` 表 `path` 字段 | 为相对路径 `app/Apps/CmsproMaps` |
| 配置分组 | 存在 `app_cmspro_maps_basic` 与 `app_cmspro_maps_server` 两组 |
| 后台菜单 | 出现「地图 → 标注管理 / 地图预览 / 应用设置」 |
| 前台页面 | `/cmspro-maps` 可打开，未配置密钥时显示友好提示 |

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
3. 在对应厂商的密码框中粘贴申请到的密钥，替换原先的空占位符：
   - 腾讯：填写「腾讯 JS Key」；
   - 高德：填写「高德 JS Key」与「高德安全密钥」两项；
   - 百度：填写「百度 JS AK」。
4. 如需服务端代理：打开「启用代理」开关，并填写对应厂商的「Web 服务」类型密钥。设置页共三个开关：「允许 iframe 嵌入」「启用服务端代理」「记录钩子日志」，请按实际需要开启。
5. 点击「保存设置」。密钥会经 Laravel `Crypt` 加密后写入 `config_items`，页面不回显明文；密码框留空表示保留已配置的密钥。保存后应用会清除配置缓存，并执行 `route:clear` 与 `config:clear`，使厂商切换与前台访问路径立即生效。

### 4.3 前端密钥的安全建议

- 前端 JS SDK 的 Key 必须以明文出现在浏览器中，这是三家 SDK 的加载方式，无法完全避免被查看。
- 个人与内部使用：务必在各平台控制台配置 **Referer 域名白名单**，只允许本站域名调用，防止 Key 被第三方站点盗用。
- 商业与生产使用：建议把 Web 服务类调用收敛到后端代理；高德安全密钥推荐通过 `serviceHost` 由后端转发，不要在前端明文暴露。
- 更换服务器 `APP_KEY` 会导致已加密密钥无法解密，非必要不要更换；确需更换时使用框架提供的 `key-migrate:export` / `key-migrate:import` 命令重加密。

### 4.4 合规红线

- 仅允许腾讯、高德、百度三家具备国内地图服务资质的底图源，禁止接入 Google Maps、Apple Maps、Bing 海外版、OpenStreetMap 境外瓦片、Mapbox 等来源。
- 不得自行绘制或改绘国界、中国台湾地区及南海诸岛等领土要素；不得标注军事禁区、涉密单位或未公开的敏感坐标。
- 批量点位数据需遵守《个人信息保护法》：不得收集、存储或公开他人位置数据；涉及个人行踪的坐标仅保存在本地私有存储中。
- 地图页面与接口的坐标统一采用 GCJ-02（国测局坐标）；百度底图在输出前自动转换为 BD-09。

### 4.5 与开发规范的两处例外说明（验收备案）

以下两项与《CMSPRO-UI 开发规范》《CmsPro-v5-应用开发文档》的通用条款存在差异，属于地图类应用的**有意识设计选择**，已在六维度验收中登记为例外，保留现状不做整改。部署前请确认已理解并接受对应风险。

| 编号 | 通用规范条款 | 本应用做法 | 例外理由 | 风险与约束 |
|------|-------------|-----------|---------|-----------|
| A02 | 所有 JS / CSS 资源必须完全本地化，禁止第三方外部链接 | 应用自有资源 `cmspro-maps.js` / `cmspro-maps.css` 随 `Assets/` 本地发布；三家地图**官方 JS SDK** 仍由 `MapProvider::sdkUrl()` 从官方域名动态加载（`map.qq.com`、`webapi.amap.com`、`api.map.baidu.com`） | 地图 SDK 由厂商按 Key 动态下发并伴随瓦片、版本与热更新，本地镜像会失效、破坏厂商授权与鉴权链路，且不存在可同时覆盖三家的合规离线包 | 浏览器必须可访问所选厂商官方域名；SDK 不可用时显示骨架屏与 Toast 提示，不会白屏。只允许三家官方域名，禁止任何境外或第三方瓦片源 |
| A06 | 设置表单中的密钥 / 口令字段保存后必须明文回显 | 密钥字段使用 `type="password"`，保存后**不回显明文**；密码框留空表示保留已配置密钥 | 安全优先：密钥以 `Crypt` 密文存储，明文回显会经页面 HTML、浏览器缓存、运维截图等渠道泄露，后台共用账号场景风险更高 | 管理员无法在页面核对已填密钥，需到厂商控制台核对，或用「重新粘贴覆盖」方式更新 |

两项例外均不改变「代码不内置任何可用密钥」这一底线。密钥申请、Referer 白名单与加密存储要求见 4.1～4.3。例外项在后续复验时应作为已知项跳过，不再重复计为缺陷。

## 五、功能验证

### 5.1 后台管理端

| 页面 URL | 验证要点 |
|----------|---------|
| `/admin/cmspro/maps/markers` | 列表分页、搜索、批量删除、按钮权限控制 |
| `/admin/cmspro/maps/markers/create` | 新增标注；可在地图选点区单击回填经纬度 |
| `/admin/cmspro/maps/markers/{id}/edit` | 编辑已有标注，表单自动回填 |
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

嵌入页支持参数：`ids`（逗号分隔的点位 ID）、`category`、`provider`、`source_app`、`source_key`、`lng`、`lat`、`zoom`。关闭「允许 iframe 嵌入」后，嵌入页返回 404 与说明页。

### 5.4 前台公开 API

| 方法 | URL | 说明 |
|------|-----|------|
| GET | `/api/cmspro/maps/markers` | 返回启用点位，支持 `ids` / `category` / `source_app` / `source_key` / `limit` |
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

## 七、卸载验证

| 检查项 | 预期结果 |
|--------|---------|
| 数据表 | `app_cmspro_maps_markers` 被 `down()` 删除 |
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
├── Services/                     # 渲染、标注、配置、代理、坐标、厂商适配
├── Models/MapMarker.php          # 标注模型
├── Migrations/                   # 幂等迁移
├── Http/Middleware/              # ForceJsonResponse 强制 JSON 响应
├── Views/                        # Admin / User / Home/maps / Components
├── Assets/js/cmspro-maps.js      # 统一前端组件（骨架屏 / Toast）
├── Assets/css/cmspro-maps.css    # 统一样式（Design Token）
├── Tests/                        # 应用级测试（含验收回归）
├── .exportignore                 # 发布排除清单
└── doc/                          # 三类应用文档
```

## 九、版本历史

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-11-06 | 初始版本 |
| 1.0.1 | 2026-11-06 | 六维度验收整改：设置白名单与分组解析、全端权限校验、强制 JSON 中间件、分页 `per_page`、缓存清理、升级废弃清单、`.exportignore`、交互与可访问性整改、13 个回归用例；A02 / A06 备案为例外（见 4.5） |
