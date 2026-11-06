# 地图 应用文档

| 项目 | 内容 |
|------|------|
| 应用 ID | `cmspro.maps` |
| 文档版本 | 1.0.0 |
| 应用版本 | 1.0.0 |
| 依赖 | PHP >= 8.3、CmsPro >= 5.0.0 |
| 官方地址 | https://www.cmspro.cn/apps/cmspro.maps |

## 应用概述

地图应用把腾讯、高德、百度三家合规地图封装成统一能力，形成「密钥配置 → 标注录入 → 独立展示 / 嵌入 → 对外扩展」的完整闭环：

- 后台管理位置标注与信息窗内容，支持地图点选回填经纬度；
- 前台提供独立展示页、单点位页与 iframe 嵌入页；
- 用户中心端按 `user_id` 隔离，只展示本人点位；
- 可选开启服务端 Web API 代理，提供地理编码与逆地理编码；
- 通过 Service、钩子点、独立 JS 组件、Blade 片段、辅助函数与嵌入 URL 供任意应用复用。

应用代码不内置任何地图密钥。使用者需到三家开放平台自行申请，并在「地图 → 应用设置」中填写；敏感密钥使用 Laravel `Crypt` 加密存储。仅允许腾讯、高德、百度三家合规底图源。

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
├── Services/              # MapService、MarkerService、SettingService、
│                          # GeocodeService、CoordinateConverter、MapProvider
├── Models/MapMarker.php   # 标注模型，时间统一 Y-m-d H:i:s
├── Migrations/            # 幂等建表迁移 app_cmspro_maps_markers
├── Views/                 # Admin / User / Home / Components 视图
├── Assets/                # js/cmspro-maps.js 统一组件、css 统一样式
├── Tests/                 # 应用级测试（单元、功能、页面渲染、扩展钩子）
└── doc/                   # 三类应用文档
```

## 应用文档

- [特性清单](./doc/CmsPro-地图应用-特性清单.md)：框架特性与实现位置对照
- [使用指南](./doc/CmsPro-地图应用-使用指南.md)：安装、三家密钥申请与替换、功能验证、合规须知
- [扩展指南](./doc/CmsPro-地图应用-扩展指南.md)：Service 方法签名、钩子点、JS 组件、Blade 片段、嵌入 URL

## 验证

在框架根目录 `code/` 下执行：

```bash
php artisan test app/Apps/CmsproMaps/Tests
```
