<?php

/**
 * 地图应用 · 默认配置
 *
 * 由 ServiceProvider::register() 合并到 config('apps.cmspro.maps')。
 * 数据库 config_items 无记录时由 cmspro_maps_config() 回退到本文件。
 * 所有密钥类配置默认值为空字符串，绝不内置任何可用密钥。
 */
return [
    'provider'            => 'tencent',
    'tencent_js_key'      => '',
    'tencent_js_sk'       => '',
    'amap_js_key'         => '',
    'amap_security_code'  => '',
    'baidu_js_ak'         => '',
    'default_lng'         => '116.397428',
    'default_lat'         => '39.90923',
    'default_zoom'        => '12',
    'access_path'         => 'cmspro-maps',
    'allow_embed'         => '1',
    'user_enabled'        => '1',
    'server_api_enabled'  => '0',
    'enable_hook_log'     => '0',
    'tencent_server_key'  => '',
    'amap_server_key'     => '',
    'baidu_server_ak'     => '',
    'http_timeout'        => '5',
];
