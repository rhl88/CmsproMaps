# CmsPro 地图应用扩展指南

> 版本：1.0.21 | 更新日期：2026-12-16
> 应用版本：1.0.21 | 应用 ID：`cmspro.maps`
> 适用应用：CmsproMaps v1.0.21+

---

## 一、概述

本应用提供四类扩展接口，任意应用可按需组合使用：

| 方式 | 适用场景 | 是否需要写 PHP |
|------|---------|---------------|
| Service 层 + 钩子点 | 其他应用在服务端注入标注、定制信息窗、覆盖渲染配置 | 是 |
| 独立 JS 组件 | 已有页面内直接渲染地图，屏蔽三家 SDK 差异 | 否 |
| Blade 片段 / 辅助函数 | 在 Blade 模板中一行输出地图 | 少量 |
| URL / iframe 嵌入 | 完全不写代码，把地图页嵌入任意系统 | 否 |

## 二、前置检查

其他应用调用前应确认本应用已安装启用，避免应用被禁用时出现类不存在错误：

```php
if (! cmspro_maps_app_enabled('cmspro.maps')) {
    return; // 地图应用未启用，跳过地图相关逻辑
}
```

该函数同时检查 `ServiceProvider` 类是否存在与 `apps` 表 `status = 1`，异常时安全返回 `false`。如需声明强依赖，可在自己应用的 `manifest.json` 中把 `cmspro.maps` 写入 `dependencies.app_ids`。

## 三、Service 层调用

所有服务均已在 `ServiceProvider::register()` 中注册为单例，可直接通过容器解析。

### 3.1 MapService（核心渲染服务）

`App\Apps\CmsproMaps\Services\MapService`

| 方法 | 签名 | 说明 |
|------|------|------|
| `provider()` | `provider(): string` | 当前默认厂商，非法配置自动回落 `tencent` |
| `isConfigured()` | `isConfigured(?string $provider = null): bool` | 指定或当前厂商的前端密钥是否已配置 |
| `renderConfig()` | `renderConfig(array $options = []): array` | 生成前端组件所需的完整配置（含 `sdkUrl`、`key`、`center`、`zoom`、`markers`） |
| `markers()` | `markers(array $filters = []): array` | 取标注数组，已合并钩子注入并转换到目标坐标系 |

`renderConfig()` 支持的 `options` 键：`provider`、`ids`、`category`、`source_app`、`source_key`、`lng`、`lat`、`zoom`、`height`、`embed`、`markers`。

```php
use App\Apps\CmsproMaps\Services\MapService;

$config = app(MapService::class)->renderConfig([
    'provider' => 'amap',
    'ids'      => [12, 15],
    'height'   => '480px',
]);
```

`markers()` 支持的 `filters` 键：`ids`（数组）、`category`、`source_app`、`source_key`、`user_id`、`keyword`、`status`、`limit`、`provider`。

### 3.2 MarkerService（标注数据服务）

`App\Apps\CmsproMaps\Services\MarkerService`

| 方法 | 签名 | 说明 |
|------|------|------|
| `paginate()` | `paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator` | 后台分页列表 |
| `findEnabled()` | `findEnabled(array $filters = []): Collection` | 仅启用点位，供前台渲染 |
| `create()` | `create(array $data): MapMarker` | 新增，内含验证兜底并触发 Action 钩子 |
| `update()` | `update(MapMarker $marker, array $data): MapMarker` | 局部更新，仅校验出现的必填字段 |
| `delete()` | `delete(MapMarker $marker): void` | 删除 |
| `validate()` | `validate(array $data, ?MapMarker $existing = null): ?string` | 返回面向用户的错误文案，无错误返回 `null` |
| `normalize()` | `normalize(array $data, ?MapMarker $existing = null): array` | 空值规范化，避免 `null` 写入 NOT NULL 列 |

**分类字段（1.0.4 起）**：写标注优先传 `category_id`（分类表主键），Service 会同步写入 `category` 名称快照；只传 `category` 名称的既有调用方仍然可用，Service 会自动解析成关联 ID。查询筛选的 `category` 同时接受分类 ID 与分类名称，无法解析时按名称快照回退，旧接口无需改动。分类改名会同步刷新所有关联标注的快照；删除前若仍被引用会返回错误文案。

其他应用可以把自己的业务点位写入本应用，用 `source_app` + `source_key` 建立归属：

```php
use App\Apps\CmsproMaps\Services\MarkerService;

app(MarkerService::class)->create([
    'title'       => 'XX 门店',
    'lng'         => 116.397428,   // 必须传 GCJ-02
    'lat'         => 39.90923,
    'address'     => '北京市东城区',
    'source_app'  => 'cmspro.shop',
    'source_key'  => 'store_1024',
    'status'      => 1,
]);

// 只取自己写入的点位
$rows = app(MarkerService::class)->findEnabled([
    'source_app' => 'cmspro.shop',
    'source_key' => 'store_1024',
]);
```

### 3.3 GeocodeService（服务端 Web API 代理）

`App\Apps\CmsproMaps\Services\GeocodeService`

| 方法 | 签名 | 说明 |
|------|------|------|
| `geocode()` | `geocode(string $address, string $region = '', ?string $provider = null): array` | 地址 → 坐标 |
| `regeocode()` | `regeocode(float $lng, float $lat, ?string $provider = null): array` | 坐标 → 地址 |

返回值为 `ApiResponse` 数组，成功时 `data` 含 `lng`、`lat`、`formatted_address`、`provider`、`action`。调用前需开启代理开关并配置对应厂商的服务端密钥。

### 3.4 工具类

| 类 | 常用方法 |
|----|---------|
| `CoordinateConverter` | `assertValid()`、`outOfChina()`、`wgs84ToGcj02()`、`gcj02ToWgs84()`、`gcj02ToBd09()`、`bd09ToGcj02()`、`forProvider()` |
| `MapProvider` | `all()`、`isValid()`、`assertValid()`、`coordinateSystem()`、`sdkUrl()`、`securityConfig()`、`webApiUrl()`、`buildParams()`、`parse()` |
| `SettingService` | `get()`、`set()`、`forget()`、`isConfigured()`、`frontendKey()`、`securityCode()`、`serverKey()`、`publicConfig()` |
| `CategoryService` | `options()`、`paginate()`、`find()`、`create()`、`update()`、`delete()`、`importLegacyCategories()`、`nameOf()`、`idOfName()`、`resolveFilterId()` |

坐标统一示例：

```php
use App\Apps\CmsproMaps\Services\CoordinateConverter;

// 设备采集的 WGS-84 坐标，转为百度底图可用的 BD-09
$point = CoordinateConverter::forProvider(116.397428, 39.90923, 'baidu', 'wgs84');
```

### 3.5 CategoryService（标注分类服务，1.0.4 起）

`App\Apps\CmsproMaps\Services\CategoryService`，分类表 `app_cmspro_maps_categories`。

| 方法 | 签名 | 说明 |
|------|------|------|
| `options()` | `options(): array` | 仅启用分类的 `[{id, name}]`，按排序值倒序，供下拉使用 |
| `paginate()` | `paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator` | 后台分类列表，附带 `markers_count` 引用计数 |
| `create()` | `create(array $data): MapCategory` | 名称必填、最长 50 字符且全表唯一 |
| `update()` | `update(MapCategory $category, array $data): MapCategory` | 改名时在事务内同步刷新关联标注的名称快照 |
| `delete()` | `delete(MapCategory $category): void` | 仍被标注引用时抛出 `InvalidArgumentException`，文案含引用数量 |
| `importLegacyCategories()` | `importLegacyCategories(): int` | 存量 `category` 名称去重建类并回填 `category_id`，幂等 |
| `resolveFilterId()` | `resolveFilterId(string $value): ?int` | 把筛选参数（ID 或名称）解析为分类 ID，无法解析返回 `null` |

```php
use App\Apps\CmsproMaps\Services\CategoryService;

$categories = app(CategoryService::class);
$category   = $categories->create(['name' => '门店', 'sort' => 5, 'status' => 1]);

// 与 MarkerService 配合：只需传分类 ID，名称快照由 Service 维护
app(\App\Apps\CmsproMaps\Services\MarkerService::class)->create([
    'title'       => 'XX 门店',
    'lng'         => 116.397428,
    'lat'         => 39.90923,
    'category_id' => $category->id,
]);
```

分类管理复用 `cmspro.maps.marker.view/create/update/delete` 四个权限码，不新增 manifest 权限声明。

## 四、钩子扩展点

钩子由 `App\Services\HookManager` 提供。Filter 回调签名为 `function ($value, ...$args)` 且**必须返回修改后的值**；注册时第 4 参数必须传自己的 `app_id`，以便应用禁用时框架自动移除钩子。

| 钩子点 | 类型 | 参数 | 用途 |
|--------|------|------|------|
| `cmspro.maps.config` | Filter | `$config, $options` | 覆盖 `provider`、`center`、`zoom`、`height` 等渲染配置 |
| `cmspro.maps.markers` | Filter | `$markers, $filters` | 注入或修改标注数组 |
| `cmspro.maps.marker.info` | Filter | `$info, $rawMarker` | 定制单个标注的信息窗内容 |
| `cmspro.maps.marker.saved` | Action | `$marker, $mode` | 标注新增（`create`）/ 更新（`update`）后触发 |

### 4.1 注入外部标注

```php
use App\Services\HookManager;

app(HookManager::class)->registerFilter(
    'cmspro.maps.markers',
    function (array $markers, array $filters) {
        $markers[] = [
            'id'      => 'shop-1024',
            'title'   => 'XX 门店',
            'lng'     => 116.397428, // GCJ-02，由 MapService 自动转换到目标坐标系
            'lat'     => 39.90923,
            'address' => '北京市东城区',
            'summary' => '营业时间 09:00 - 21:00',
        ];
        return $markers;
    },
    10,
    'cmspro.shop'
);
```

### 4.2 定制信息窗与覆盖配置

```php
app(HookManager::class)->registerFilter('cmspro.maps.marker.info', function (array $info) {
    $info['summary'] .= '（数据来源：门店系统）';
    return $info;
}, 10, 'cmspro.shop');

app(HookManager::class)->registerFilter('cmspro.maps.config', function (array $config) {
    $config['zoom'] = 14;
    return $config;
}, 10, 'cmspro.shop');
```

### 4.3 监听标注变更

```php
app(HookManager::class)->registerAction(
    'cmspro.maps.marker.saved',
    function ($marker, string $mode) {
        // $mode 为 create 或 update
    },
    10,
    'cmspro.shop'
);
```

## 五、辅助函数

| 函数 | 说明 |
|------|------|
| `cmspro_maps_config($key, $default = null)` | 读取应用配置，敏感密钥自动解密 |
| `cmspro_maps_forget_config_cache(array $keys)` | 清除配置缓存 |
| `cmspro_maps_url($path = '')` | 生成前台页面 URL |
| `cmspro_maps_embed_url(array $params = [])` | 生成 iframe 嵌入 URL |
| `cmspro_maps_render(array $options = [])` | 返回地图容器与初始化脚本的 HTML |
| `cmspro_maps_app_enabled($appId)` | 判断应用是否已安装启用 |

```php
// 在其他应用的 Blade 中
{!! cmspro_maps_render(['height' => '420px', 'category' => '门店']) !!}
```

## 六、独立 JS 组件

资源路径：`/apps/cmspro.maps/js/cmspro-maps.js`（由系统安装时自动发布，禁止手工复制到 `public/` 后再提交）。

```html
<div id="my-map" class="cmspro-maps-container" style="height: 420px;"></div>
<script src="{{ asset('apps/cmspro.maps/js/cmspro-maps.js') }}"></script>
<script>
    // config 由 MapService::renderConfig() 生成，服务端注入
    CmsproMaps.init(document.getElementById('my-map'), config);
</script>
```

| 方法 | 说明 |
|------|------|
| `CmsproMaps.init(container, config)` | 初始化地图与标注，返回 `Promise`；未配置密钥时显示友好提示 |
| `CmsproMaps.pick(container, config, callback)` | 地图选点，回调 `(lng, lat)` 为内部 GCJ-02 坐标；返回的 `Promise` 解析值为地图上下文，1.0.10 起上下文附带 `locate(lng, lat)`，可按 GCJ-02 坐标平移地图并放置定位标记（不触发选点回调）；1.0.11 起再附带 `search(keyword)`，直接调用当前厂商前端 JS SDK 的地点检索 |
| `CmsproMaps.toInternal(lng, lat, provider)` | 把厂商坐标转换为 GCJ-02 |
| `CmsproMaps.toast(message, type)` | 页面级轻提示，`type` 可取 `info` / `success` / `danger` / `warning`，复用页面内的 `aria-live` 容器 |
| `CmsproMaps.version` | 组件版本号，当前 `1.0.15` |

自动初始化：给容器加 `data-cmspro-maps` 属性，并通过 `window.CMSPRO_MAPS_CONFIG` 或 `data-config`（JSON 字符串）传入配置即可，组件在 `DOMContentLoaded` 时自动调用 `init()`。

组件内置三家 SDK 加载逻辑：腾讯使用 `TMap` GL JS、高德使用 JS API 2.0（加载前注入 `_AMapSecurityConfig`）、百度使用 `BMapGL`。信息窗内容全部经过 HTML 转义，跳转链接仅允许 `http(s)://`。1.0.1 起，`init()` / `pick()` 在加载官方 SDK 前会先渲染骨架屏；SDK 加载失败或未配置密钥时通过 Toast 给出明确提示，不再出现无反馈的空白容器。骨架屏与 Toast 均遵循 `prefers-reduced-motion`。

1.0.6 起，百度 GL v1.0 按官方推荐的异步方式加载：`MapProvider::sdkUrl()` 生成的地址带 `callback=__cmsproMapsBaiduReady`，百度引导脚本因此改用 `appendChild` 插入真正的 SDK，并在就绪后调用该回调。组件会在插入脚本前注册全局回调、忽略引导脚本自身的 `onload`（此时 `BMapGL` 只是空占位对象）、按 `BMapGL.Map` 构造器判定真正就绪，同时提供 15 秒超时兜底、失败清理与重试能力。扩展应用若直接传入旧版百度 SDK 地址，组件会自动补齐 `callback` 参数，无需改动业务代码。腾讯与高德仍按各自 `onload` 结算，逻辑不变。

1.0.5 起，标记图标由每个点位的 `icon` / `color` 动态生成：腾讯 `MultiMarker` 为每个点位建立独立 `MarkerStyle`，高德使用独立 `Icon`，百度通过 `setIcon()` 应用（不支持时保持默认标记）。颜色仅接受 `/^#[0-9a-fA-F]{6}$/`，非法值回退 `#1e9fff`；`icon` 未知值回退水滴形状。因此 `markers` 数组中的 `icon`、`color` 字段现在会真实影响渲染效果。

1.0.7 起，配置新增可选开关 `autoOpenInfo`：为 `true` 时，地图就绪后自动打开第一个点位的信息窗，腾讯 / 高德 / 百度三家均已适配，适用于单点位详情页；默认 `false`，首页与嵌入页不受影响。单点位页 `/{前缀}/{id}` 由服务端注入该开关，同时把 `center` 设为目标点位（与 `markers[0]` 同坐标系，百度底图同为 BD-09，不做二次转换），并在地图上方渲染详情卡片。扩展应用自行调用 `CmsproMaps.init()` 时也可传入该开关，既有方法签名保持不变。

1.0.10 起，`CmsproMaps.pick()` 解析出的地图上下文新增 `locate(lng, lat)`：入参为内部 GCJ-02 坐标，组件按当前厂商转换为地图坐标（百度自动 GCJ-02 → BD-09，与后端 `CoordinateConverter::forProvider()` 一致）后平移地图并放置橙红色定位标记，重复调用会替换上一个定位标记；不触发选点回调。

1.0.11 起，`CmsproMaps.pick()` 解析出的地图上下文再新增 `search(keyword)`：返回 `Promise<Array<{name, address, lng, lat}>>`，坐标统一为内部 GCJ-02（百度 BD-09 结果已转换）。该方法直接调用所选厂商前端 JS SDK 的地点检索，不经过服务端代理：腾讯走 `TMap.service.Suggestion`（`MapProvider::sdkUrl()` 生成的腾讯 SDK 地址已追加 `libraries=service`），高德按需加载 `AMap.PlaceSearch` 插件，百度使用内置 `BMapGL.LocalSearch`（优先以「全国」为检索区域，不被当前 SDK 版本接受时回退为地图实例所在城市）。检索能力需在对应厂商控制台为该 Key 开通地点检索 / Web 服务权限，否则 `Promise` 会以带厂商错误信息的 `Error` 拒绝。后台标注表单的「地点搜索」即用 `ctx.search()` 展示候选列表、再用 `ctx.locate()` 定位。

1.0.12 起，组件对百度坐标做了墨卡托兜底：百度 GL 部分版本 `BMapGL.LocalSearch` 返回的 `poi.point` 以及个别场景的地图点击坐标为 BD09MC 米制坐标（数值量级千万/百万），组件通过 `BD09MC_TO_BD09` 官方 MC2LL 系数表与 `bd09McToBd09()` 将其还原为 BD-09 经纬度后再转内部 GCJ-02，避免回填出超出 ±180 / ±90 的非法经纬度导致保存校验失败。既有方法签名与行为保持不变。

## 七、Blade 片段

```blade
@include('cmspro.maps::Components.map', ['options' => ['height' => '360px', 'category' => '门店']])
```

片段会自行调用 `MapService::renderConfig()` 生成配置、输出容器并调用 `CmsproMaps.init()`，容器 ID 自动生成，可在同一页面多次引入。

## 八、URL / iframe 嵌入

```html
<iframe src="{{ cmspro_maps_embed_url(['ids' => '1,2', 'provider' => 'amap']) }}"
        width="100%" height="520" frameborder="0"></iframe>
```

也可用公开接口按需拉取点位：

```javascript
fetch('/api/cmspro/maps/markers?category=' + encodeURIComponent('门店'))
    .then(function (res) { return res.json(); })
    .then(function (res) {
        // window.CMSPRO_MAPS_CONFIG 由服务端 MapService::renderConfig() 注入页面
        var config = Object.assign({}, window.CMSPRO_MAPS_CONFIG, { markers: res.data });
        CmsproMaps.init(document.getElementById('my-map'), config);
    });
```

> 前端 SDK 地址与密钥必须由服务端 `MapService::renderConfig()` 生成后注入，不要在前端代码或静态文件中硬编码任何密钥。

> 1.0.1 起，所有 `/api/cmspro/maps` 接口均挂载应用内 `ForceJsonResponse` 中间件，无论请求是否带 JSON `Accept`，参数校验失败都返回结构化 JSON（如 `{"code":40001,...}`）而非 302 跳转；`fetch` 侧应按 `code` 判断成功与否，不要依赖 HTTP 3xx。

## 九、模型引用

`App\Apps\CmsproMaps\Models\MapMarker`，表名 `app_cmspro_maps_markers`。

| 字段 | 类型 | 说明 |
|------|------|------|
| `id` | bigint | 主键 |
| `title` | string | 标注名称 |
| `category_id` | bigint nullable | 关联 `app_cmspro_maps_categories.id`，1.0.4 起新增；写入时优先传此字段 |
| `category` | string | 分类名称快照，兼容旧调用方；分类改名时由 `CategoryService` 同步刷新 |
| `lng` / `lat` | decimal(10,6) | GCJ-02 经纬度 |
| `address` / `contact` / `phone` | string | 地址 / 联系人 / 电话 |
| `image` / `summary` / `link_url` / `extra` | string | 信息窗内容 |
| `icon` | string | 标注图标标识，预设 `default` / `circle` / `square` / `diamond` / `star`，与前端 `ICON_SHAPES` 对应；未知值回退水滴 |
| `color` | string | 标注颜色，后台提供 6 个语义色下拉；前端仅接受 6 位十六进制，非法值回退 `#1e9fff` |
| `status` | tinyint | 0 禁用、1 启用 |
| `sort` | int | 排序值，越大越靠前 |
| `user_id` | bigint | 归属前台用户 |
| `source_app` / `source_key` | string | 来源应用与业务键 |
| `create_time` / `update_time` | timestamp | 输出格式统一 `Y-m-d H:i:s` |

可用作用域：`enabled()`、`ofCategory()`、`ofUser()`、`ofSource()`。

分类模型 `App\Apps\CmsproMaps\Models\MapCategory`，表名 `app_cmspro_maps_categories`，字段：`id`、`name`（唯一，最长 50 字符）、`sort`、`status`（0 禁用 / 1 启用）、`create_time`、`update_time`；`markers()` 为一对多关联，用于引用计数与删除拦截。

## 十、注意事项

1. **数据隔离**：跨应用写入点位时务必设置 `source_app` 与 `source_key`，避免与其他应用的数据互相覆盖；用户端数据按 `user_id` 隔离。
2. **钩子归属**：注册钩子的第 4 参数必须是自己应用的 `app_id`，不要借用 `cmspro.maps`，否则本应用禁用时钩子不会被正确清理。
3. **坐标系**：写入与入参一律使用 GCJ-02。只有调用底层 `MapProvider` 或直接使用厂商 SDK 时才需要处理 BD-09。
4. **配置缓存**：通过 `SettingService::set()` 或应用设置页保存配置后会自动清缓存；若直接改 `config_items` 表，需调用 `cmspro_maps_forget_config_cache()`。
5. **密钥安全**：前端 SDK 密钥必然出现在浏览器中，请配置 Referer 域名白名单；所有密钥落库使用 `Crypt` 加密，设置页文本框会明文回显已配置值，请收紧「地图-设置管理」权限；公开 API 响应与 `MapService::publicConfig()` 仍不下发任何服务端密钥。
6. **事务边界**：`cmspro.maps.marker.saved` 在 `create()` / `update()` 完成后触发，回调内的副作用不会随本应用写入一起回滚，请勿在回调内做需要强一致性的操作。
7. **合规范围**：只允许腾讯、高德、百度三家底图；不得引入境外或不合格瓦片源，不得改绘国界与敏感区域，不得公开他人位置数据。
8. **测试落点**：其他应用针对本应用写的测试应放在自己应用的 `Tests/` 目录，不要放入框架 `tests/`。
9. **配置写入**：需要修改本应用配置时请走 `SettingService::set()`，键必须在 `ALLOWED_KEYS` 白名单内；直接写 `config_items` 表会绕过密钥加密与缓存清理。
10. **分页参数**：后台与用户端列表接口的分页参数为 `per_page`（Layui `limitName` 同名）；公开点位接口的 `limit` 表示取数上限，两者语义不同，不要混用。
11. **分类字段**：1.0.4 起新增写入标注请传 `category_id`，不要同时传 `category_id` 与 `category`（`category_id` 优先，名称快照会被覆盖）；直接改 `category` 列会绕过快照同步逻辑，请通过 `CategoryService::update()` 改名。

## 十一、版本与更新日志

| 版本 | 日期 | 更新人 | 说明 |
|------|------|--------|------|
| 1.0.0 | 2026-11-06 | 开发团队 | 初始版本，提供四类扩展接口与四个自定义钩子点 |
| 1.0.1 | 2026-11-06 | 开发团队 | 六维度验收整改：新增 `CmsproMaps.toast()`、骨架屏与 SDK 加载失败提示；全部 API 强制 JSON 响应；配置写入白名单。四类扩展接口的方法签名与行为保持不变 |
| 1.0.2 | 2026-11-07 | 开发团队 | 设置页密钥改为文本框明文回显（落库仍加密），清空并保存即删除密钥；组件版本号同步 1.0.2。四类扩展接口的方法签名与行为保持不变 |
| 1.0.3 | 2026-11-07 | 开发团队 | 后台标注列表名称新增前台单点位页链接；组件版本号同步 1.0.3。四类扩展接口的方法签名与行为保持不变 |
| 1.0.4 | 2026-11-07 | 开发团队 | 新增 `CategoryService` 与分类表；`MarkerService` 支持 `category_id` 写入并兼容旧的 `category` 名称写法，筛选 ID / 名称双向兼容；组件版本号同步 1.0.4。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.5 | 2026-11-07 | 开发团队 | 标注表单图标 / 颜色改为下拉选择；`markers` 中的 `icon` / `color` 现会真实影响标记渲染（形状 + 颜色，颜色有十六进制白名单）；组件版本号同步 1.0.5。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.6 | 2026-11-07 | 开发团队 | 百度 GL v1.0 改为官方异步回调加载：`sdkUrl()` 带 `callback`，组件按 `BMapGL.Map` 判定就绪并提供超时兜底；扩展应用传入旧版百度 SDK 地址时自动补齐 `callback`，无需改动业务代码；组件版本号同步 1.0.6。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.7 | 2026-11-07 | 开发团队 | 组件新增可选配置 `autoOpenInfo`（地图就绪后自动打开首个点位信息窗，三家 SDK 均适配）；单点位页由服务端注入该开关并把 `center` 设为目标点位，页面另渲染标注详情卡片；首页与嵌入页行为不变，默认 `false`；组件版本号同步 1.0.7。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.8 | 2026-11-07 | 开发团队 | 后台应用设置页改为三个 Tab 分组（地图厂商 / 默认视图 / 服务端 Web API 代理），配置项与接口不变。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.9 | 2026-12-16 | 开发团队 | 设置页「地图厂商」Tab 只显示当前默认厂商的密钥表单，隐藏面板仍随表单提交；纯后台界面调整，配置项与接口不变。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.10 | 2026-12-16 | 开发团队 | `pick()` 解析出的地图上下文新增 `locate(lng, lat)`（GCJ-02 入参，平移地图并放置定位标记，三家 SDK 适配）；后台标注表单分类 / 经度 / 纬度同行显示并新增关键词搜索定位；组件版本号同步 1.0.10。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.11 | 2026-12-16 | 开发团队 | `pick()` 解析出的地图上下文新增 `search(keyword)`（直接调用腾讯 `TMap.service.Suggestion` / 高德 `AMap.PlaceSearch` / 百度 `BMapGL.LocalSearch` 前端 SDK 地点检索，统一返回 GCJ-02 结果数组）；腾讯 `MapProvider::sdkUrl()` 地址追加 `libraries=service`；后台标注表单改为「地图信息 / 标注信息」两个 Tab，地点搜索不再依赖服务端代理；组件版本号同步 1.0.11。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.12 | 2026-12-16 | 开发团队 | 后台标注表单「信息窗图片」新增上传功能（调用系统附件上传接口并回填地址、缩略图预览与移除）；纯后台界面调整，组件版本号保持 1.0.11，配置项与四类扩展接口不变 |
| 1.0.13 | 2026-12-16 | 开发团队 | 修复设置页「默认厂商」下拉被容器裁剪遮挡（Tab 容器 overflow 改为 visible、下拉层级抬高），标注表单 Tab 容器同步处理；纯后台样式修复，组件版本号保持 1.0.11，配置项与四类扩展接口不变 |
| 1.0.14 | 2026-12-16 | 开发团队 | 后台标注表单「信息窗图片」新增「选择图片」按钮（复用框架附件管理选择器并回填地址）；纯后台界面调整，组件版本号保持 1.0.11，配置项与四类扩展接口不变 |
| 1.0.15 | 2026-12-16 | 开发团队 | 组件新增 BD09MC（百度墨卡托米制坐标）→ BD-09 还原逻辑，`search()` 百度分支与百度地图点击回调越界坐标自动还原，修复保存报「经度超出有效范围」；组件版本号同步 1.0.12。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.16 | 2026-12-16 | 开发团队 | 腾讯 Suggestion 检索兼容 WebServiceAPI 签名校验（servicesk 参数，配置项 	encent_js_sk / 渲染配置 serviceSk），腾讯与高德检索失败按状态码映射为可操作中文提示；组件版本号同步 1.0.13。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.17 | 2026-12-16 | 开发团队 | 信息窗图片地址白名单新增本站根路径（/uploads/...）支持，修复附件图片在前台不显示；组件版本号同步 1.0.14。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.18 | 2026-12-16 | 开发团队 | 信息窗图片最大高度限制与布局优化（140px 图片区 + 两列字段 + 正文滚动区）；组件版本号同步 1.0.15。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.19 | 2026-12-16 | 开发团队 | 用户端「我的点位」新增新建 / 编辑 / 删除入口与用户端详情接口，复用后台标注表单；组件版本号保持 1.0.15。四类扩展接口的既有方法签名与行为保持不变 |
| 1.0.20 | 2026-12-16 | 用户端「我的点位」列表页移除顶部「说明」卡片，只保留搜索条件与点位列表，页面更紧凑；无数据库变更，组件版本号保持 1.0.15 |
| 1.0.21 | 2026-12-16 | 开发团队 | 标注列表增加添加人来源字段（creator_type / creator_name），用户端标注名称链接前台单点位页，新增用户端开关与拦截中间件；组件版本号保持 1.0.15。四类扩展接口的既有方法签名与行为保持不变 |
