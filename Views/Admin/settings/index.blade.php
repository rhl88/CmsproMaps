<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
        .layui-form { height: 100%; }
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; margin: 0; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .layui-form-label { white-space: nowrap; }
        .key-status { color: #52c41a; font-size: 12px; }
        .key-missing { color: #faad14; font-size: 12px; }
        .config-tips { color: #8391a5; font-size: 12px; line-height: 1.7; }
    </style>
</head>
<body>
<form class="layui-form" lay-filter="settingForm">
    <div class="layui-row">
        <blockquote class="layui-elem-quote">密钥须由使用者自行到各厂商开放平台申请，本应用不内置任何密钥。密码框留空表示保留已配置的密钥。</blockquote>

        <fieldset class="layui-elem-field"><legend>地图厂商</legend>
            <div class="layui-field-box">
                <div class="layui-form-item">
                    <label class="layui-form-label">默认厂商</label>
                    <div class="layui-input-block">
                        <select name="provider">
                            <option value="tencent" @selected(($values['provider'] ?? '') === 'tencent')>腾讯地图</option>
                            <option value="amap" @selected(($values['provider'] ?? '') === 'amap')>高德地图</option>
                            <option value="baidu" @selected(($values['provider'] ?? '') === 'baidu')>百度地图</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">腾讯 JS Key</label>
                    <div class="layui-input-block">
                        <input type="password" name="tencent_js_key" class="layui-input" autocomplete="new-password" placeholder="请到腾讯位置服务开放平台申请">
                        <div class="config-tips">
                            @if ($hasKeys['tencent_js_key'] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                            申请入口：lbs.qq.com → 控制台 → 创建应用 → 添加 Key（勾选 Web端 JavaScript GL）。请配置 Referer 域名白名单。
                        </div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">高德 JS Key</label>
                    <div class="layui-input-block">
                        <input type="password" name="amap_js_key" class="layui-input" autocomplete="new-password" placeholder="请到高德开放平台申请">
                        <div class="config-tips">
                            @if ($hasKeys['amap_js_key'] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                            申请入口：lbs.amap.com → 控制台 → 应用类型选「Web端(JS API)」。
                        </div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">高德安全密钥</label>
                    <div class="layui-input-block">
                        <input type="password" name="amap_security_code" class="layui-input" autocomplete="new-password" placeholder="JS API 2.0 必填 securityJsCode">
                        <div class="config-tips">
                            @if ($hasKeys['amap_security_code'] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                            商业用途建议改用后端代理转发，避免前端明文暴露安全密钥。
                        </div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">百度 JS AK</label>
                    <div class="layui-input-block">
                        <input type="password" name="baidu_js_ak" class="layui-input" autocomplete="new-password" placeholder="请到百度地图开放平台申请">
                        <div class="config-tips">
                            @if ($hasKeys['baidu_js_ak'] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                            申请入口：lbsyun.baidu.com → 控制台 → 应用类型选「浏览器端」并开启 JavaScript GL。
                        </div>
                    </div>
                </div>
            </div>
        </fieldset>

        <fieldset class="layui-elem-field"><legend>默认视图</legend>
            <div class="layui-field-box">
                <div class="layui-form-item">
                    <label class="layui-form-label">中心点经纬度</label>
                    <div class="layui-input-inline" style="width:150px;"><input type="text" name="default_lng" value="{{ $values['default_lng'] ?? '' }}" class="layui-input"></div>
                    <div class="layui-input-inline" style="width:150px;"><input type="text" name="default_lat" value="{{ $values['default_lat'] ?? '' }}" class="layui-input"></div>
                    <div class="layui-form-mid layui-word-aux">GCJ-02 坐标</div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">缩放级别</label>
                    <div class="layui-input-block"><input type="number" name="default_zoom" value="{{ $values['default_zoom'] ?? '12' }}" class="layui-input" style="width:150px;"></div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">前台路径前缀</label>
                    <div class="layui-input-block"><input type="text" name="access_path" value="{{ $values['access_path'] ?? '' }}" class="layui-input"></div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">允许 iframe 嵌入</label>
                    <div class="layui-input-block"><input type="checkbox" name="allow_embed" value="1" lay-skin="switch" @checked(($values['allow_embed'] ?? '1') === '1')></div>
                </div>
            </div>
        </fieldset>

        <fieldset class="layui-elem-field"><legend>服务端 Web API 代理</legend>
            <div class="layui-field-box">
                <div class="layui-form-item">
                    <label class="layui-form-label">启用代理</label>
                    <div class="layui-input-block"><input type="checkbox" name="server_api_enabled" value="1" lay-skin="switch" @checked(($values['server_api_enabled'] ?? '0') === '1')></div>
                </div>
                @foreach (['tencent_server_key' => '腾讯 WebService Key', 'amap_server_key' => '高德 Web服务 Key', 'baidu_server_ak' => '百度 Web服务 AK'] as $key => $label)
                    <div class="layui-form-item">
                        <label class="layui-form-label">{{ $label }}</label>
                        <div class="layui-input-block">
                            <input type="password" name="{{ $key }}" class="layui-input" autocomplete="new-password" placeholder="仅在服务端使用，不会输出到前端">
                            <div class="config-tips">
                                @if ($hasKeys[$key] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                                请到对应开放平台申请「Web服务」类型的密钥。
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="layui-form-item">
                    <label class="layui-form-label">超时（秒）</label>
                    <div class="layui-input-block"><input type="number" name="http_timeout" value="{{ $values['http_timeout'] ?? '5' }}" class="layui-input" style="width:150px;"></div>
                </div>
            </div>
        </fieldset>
    </div>
    <div class="bottom">
        <div class="button-container">
            <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">保存设置</button>
        </div>
    </div>
</form>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { top.location.href = '/admin/login'; } }
    });

    layui.form.on('submit(save)', function (data) {
        var payload = data.field;
        // Layui 开关未勾选时不提交该字段，需显式补 0
        ['allow_embed', 'server_api_enabled'].forEach(function (key) {
            if (!(key in payload)) { payload[key] = '0'; }
        });
        $.ajax({
            url: '/admin/cmspro/maps/api/settings',
            type: 'PUT',
            data: payload,
            success: function (res) {
                layer.msg(res.message || (res.code === 0 ? '保存成功' : '保存失败'), { icon: res.code === 0 ? 1 : 2 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
