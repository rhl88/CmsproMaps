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
    <link rel="stylesheet" href="{{ asset('apps/cmspro.maps/css/cmspro-maps.css') }}">
    <style>
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-form { height: 100%; }
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; margin: 0; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid var(--cmspro-maps-border); text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .layui-form-label { white-space: nowrap; }
        .key-status { color: var(--cmspro-maps-success); font-size: 12px; }
        .key-missing { color: var(--cmspro-maps-warning); font-size: 12px; }
        .config-tips { color: var(--cmspro-maps-text); font-size: 12px; line-height: 1.7; }

        /* Tab 分组：三组配置项共用同一个 form，保存时整表收集。
           不能给容器加 overflow: hidden，否则会裁剪「默认厂商」下拉列表等浮层 */
        .settings-tab { background: #fff; border: 1px solid var(--cmspro-maps-border); border-radius: var(--cmspro-maps-radius); overflow: visible; }
        .settings-tab > .layui-tab-title { background: var(--cmspro-maps-bg); border-bottom: 1px solid var(--cmspro-maps-border); padding-left: 5px; border-radius: var(--cmspro-maps-radius) var(--cmspro-maps-radius) 0 0; }
        .settings-tab > .layui-tab-title li { min-width: 0; }
        .settings-tab > .layui-tab-title li i { margin-right: 5px; }
        .settings-tab .layui-tab-content { padding: 20px 15px; }
        .settings-tab .layui-tab-item .layui-form-item:last-child { margin-bottom: 0; }
        /* 每个面板顶部的一行说明，替代原先的 card-header */
        .tab-note { color: var(--cmspro-maps-text); font-size: 12px; line-height: 1.7; padding: 0 0 15px 110px; margin-bottom: 15px; border-bottom: 1px dashed var(--cmspro-maps-border); }
        /* 地图厂商：只显示当前所选默认厂商的密钥表单；其余厂商面板隐藏但仍留在表单内，保存时一并提交、已填密钥不丢 */
        .provider-panel { display: none; }
        .provider-panel.is-active { display: block; }
        /* 默认厂商下拉：抬高层级，避免展开的下拉列表被下方厂商密钥面板或容器遮住 */
        .provider-select-item { position: relative; z-index: 30; }
        .provider-select-item .layui-form-select dl { z-index: 9999; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<form class="layui-form" lay-filter="settingForm">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md12">
            <blockquote class="layui-elem-quote">密钥须由使用者自行到各厂商开放平台申请，本应用不内置任何密钥。文本框直接显示已配置的密钥；修改时输入新值覆盖保存，清空文本框并保存即删除该密钥。请妥善保管可查看设置页的账号。</blockquote>
        </div>

        <div class="layui-col-md12">
            <div class="layui-tab layui-tab-brief settings-tab" lay-filter="settingsTab">
                <ul class="layui-tab-title">
                    <li class="layui-this"><i class="fa fa-cog" aria-hidden="true"></i>基本设置</li>
                    <li><i class="fa fa-map" aria-hidden="true"></i>地图厂商</li>
                    <li><i class="fa fa-crosshairs" aria-hidden="true"></i>默认视图</li>
                    <li><i class="fa fa-server" aria-hidden="true"></i>服务端 Web API 代理</li>
                </ul>
                <div class="layui-tab-content">

                    {{-- ========== Tab 0：基本设置（用户端开关） ========== --}}
                    <div class="layui-tab-item layui-show">
                        <div class="tab-note">应用基础功能开关，保存后即时生效。</div>
                        <div class="layui-form-item">
                            <label class="layui-form-label" for="user_enabled">用户端开关</label>
                            <div class="layui-input-block">
                                <input type="checkbox" name="user_enabled" id="user_enabled" value="1" lay-skin="switch" lay-text="开启|关闭" @checked(($values['user_enabled'] ?? '1') === '1')>
                                <div class="config-tips">开启后用户端菜单显示「我的地图 / 我的点位」并允许访问；关闭后禁用并隐藏该菜单，直接访问用户端地址也会被拒绝。</div>
                            </div>
                        </div>
                    </div>

                    {{-- ========== Tab 1：地图厂商（provider + 4 个前端密钥） ========== --}}
                    <div class="layui-tab-item">
                        @php
                            // 默认厂商取已保存值；未配置或非法值回退腾讯（与下拉首项一致）
                            $currentProvider = in_array(($values['provider'] ?? ''), ['tencent', 'amap', 'baidu'], true)
                                ? $values['provider']
                                : 'tencent';
                        @endphp
                        <div class="tab-note">选择本次使用的底图厂商，并填入该厂商的前端 JS SDK 密钥。下方只显示所选厂商的密钥表单；其他厂商已填的密钥会原样保留，切换回来无需重新申请。</div>
                        <div class="layui-form-item provider-select-item">
                            <label class="layui-form-label" for="provider">默认厂商</label>
                            <div class="layui-input-block">
                                <select name="provider" id="provider" lay-filter="provider">
                                    <option value="tencent" @selected($currentProvider === 'tencent')>腾讯地图</option>
                                    <option value="amap" @selected($currentProvider === 'amap')>高德地图</option>
                                    <option value="baidu" @selected($currentProvider === 'baidu')>百度地图</option>
                                </select>
                            </div>
                        </div>

                        {{-- 腾讯表单：仅默认厂商为腾讯时显示 --}}
                        <div class="provider-panel{{ $currentProvider === 'tencent' ? ' is-active' : '' }}" data-provider="tencent">
                            <div class="layui-form-item">
                                <label class="layui-form-label" for="tencent_js_key">腾讯 JS Key</label>
                                <div class="layui-input-block">
                                    <input type="text" name="tencent_js_key" id="tencent_js_key" value="{{ $values['tencent_js_key'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="请输入腾讯 JS Key">
                                    <div class="config-tips">
                                        @if ($hasKeys['tencent_js_key'] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                                        申请入口：lbs.qq.com → 控制台 → 创建应用 → 添加 Key（勾选 Web端 JavaScript GL）。请配置 Referer 域名白名单。
                                    </div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label" for="tencent_js_sk">腾讯 JS SK</label>
                                <div class="layui-input-block">
                                    <input type="text" name="tencent_js_sk" id="tencent_js_sk" value="{{ $values['tencent_js_sk'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="未开启签名校验可留空">
                                    <div class="config-tips">
                                        @if ($hasKeys['tencent_js_sk'] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                                        腾讯控制台 → Key 设置 → WebServiceAPI 开启「签名校验」时必须填写对应 SK；也可改为「域名白名单」校验，无需填写 SK。
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 高德表单：仅默认厂商为高德时显示 --}}
                        <div class="provider-panel{{ $currentProvider === 'amap' ? ' is-active' : '' }}" data-provider="amap">
                            <div class="layui-form-item">
                                <label class="layui-form-label" for="amap_js_key">高德 JS Key</label>
                                <div class="layui-input-block">
                                    <input type="text" name="amap_js_key" id="amap_js_key" value="{{ $values['amap_js_key'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="请输入高德 JS Key">
                                    <div class="config-tips">
                                        @if ($hasKeys['amap_js_key'] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                                        申请入口：lbs.amap.com → 控制台 → 应用类型选「Web端(JS API)」。地点检索要求 JS Key 与安全密钥配套，误填「Web服务」类型的 Key 会报 10009 平台不匹配。
                                    </div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label" for="amap_security_code">高德安全密钥</label>
                                <div class="layui-input-block">
                                    <input type="text" name="amap_security_code" id="amap_security_code" value="{{ $values['amap_security_code'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="请输入 securityJsCode">
                                    <div class="config-tips">
                                        @if ($hasKeys['amap_security_code'] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                                        请填写与「高德 JS Key」同一应用下的安全密钥 securityJsCode（JS API 2.0 强制要求）。商业用途建议改用后端代理转发，避免前端明文暴露安全密钥。
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 百度表单：仅默认厂商为百度时显示 --}}
                        <div class="provider-panel{{ $currentProvider === 'baidu' ? ' is-active' : '' }}" data-provider="baidu">
                            <div class="layui-form-item">
                                <label class="layui-form-label" for="baidu_js_ak">百度 JS AK</label>
                                <div class="layui-input-block">
                                    <input type="text" name="baidu_js_ak" id="baidu_js_ak" value="{{ $values['baidu_js_ak'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="请输入百度 JS AK">
                                    <div class="config-tips">
                                        @if ($hasKeys['baidu_js_ak'] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                                        申请入口：lbsyun.baidu.com → 控制台 → 应用类型选「浏览器端」并开启 JavaScript GL。
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ========== Tab 2：默认视图（中心点 / 缩放 / 前台路径 / 嵌入开关） ========== --}}
                    <div class="layui-tab-item">
                        <div class="tab-note">前台展示页与后台选点区的初始视图参数。修改「前台路径前缀」后保存会自动清理路由缓存，即刻生效。</div>
                        <div class="layui-form-item">
                            <label class="layui-form-label" for="default_lng">中心点经纬度</label>
                            <div class="layui-input-inline" style="width:150px;"><input type="text" name="default_lng" id="default_lng" value="{{ $values['default_lng'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="经度"></div>
                            <div class="layui-input-inline" style="width:150px;"><input type="text" name="default_lat" id="default_lat" aria-label="中心点纬度" value="{{ $values['default_lat'] ?? '' }}" class="layui-input" autocomplete="off" placeholder="纬度"></div>
                            <div class="layui-form-mid layui-word-aux">GCJ-02 坐标</div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label" for="default_zoom">缩放级别</label>
                            <div class="layui-input-block"><input type="number" name="default_zoom" id="default_zoom" value="{{ $values['default_zoom'] ?? '12' }}" class="layui-input" style="width:150px;"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label" for="access_path">前台路径前缀</label>
                            <div class="layui-input-block"><input type="text" name="access_path" id="access_path" value="{{ $values['access_path'] ?? '' }}" class="layui-input" autocomplete="off"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label" for="allow_embed">允许 iframe 嵌入</label>
                            <div class="layui-input-block"><input type="checkbox" name="allow_embed" id="allow_embed" value="1" lay-skin="switch" @checked(($values['allow_embed'] ?? '1') === '1')></div>
                        </div>
                    </div>

                    {{-- ========== Tab 3：服务端 Web API 代理（开关 + 3 个服务端密钥 + 超时 + 钩子日志） ========== --}}
                    <div class="layui-tab-item">
                        <div class="tab-note">开启后由后端代理地理编码 / 逆地理编码请求，需另填对应厂商「Web服务」类型的密钥。服务端密钥不会下发到前端。</div>
                        <div class="layui-form-item">
                            <label class="layui-form-label" for="server_api_enabled">启用代理</label>
                            <div class="layui-input-block"><input type="checkbox" name="server_api_enabled" id="server_api_enabled" value="1" lay-skin="switch" @checked(($values['server_api_enabled'] ?? '0') === '1')></div>
                        </div>
                        @foreach (['tencent_server_key' => '腾讯 WebService Key', 'amap_server_key' => '高德 Web服务 Key', 'baidu_server_ak' => '百度 Web服务 AK'] as $key => $label)
                            <div class="layui-form-item">
                                <label class="layui-form-label" for="{{ $key }}">{{ $label }}</label>
                                <div class="layui-input-block">
                                    <input type="text" name="{{ $key }}" id="{{ $key }}" value="{{ $values[$key] ?? '' }}" class="layui-input" autocomplete="off" placeholder="请输入{{ $label }}">
                                    <div class="config-tips">
                                        @if ($hasKeys[$key] ?? false)<span class="key-status">已配置</span>@else<span class="key-missing">未配置</span>@endif
                                        请到对应开放平台申请「Web服务」类型的密钥。
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        <div class="layui-form-item">
                            <label class="layui-form-label" for="http_timeout">超时（秒）</label>
                            <div class="layui-input-block"><input type="number" name="http_timeout" id="http_timeout" value="{{ $values['http_timeout'] ?? '5' }}" class="layui-input" style="width:150px;"></div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label" for="enable_hook_log">记录扩展钩子日志</label>
                            <div class="layui-input-block"><input type="checkbox" name="enable_hook_log" id="enable_hook_log" value="1" lay-skin="switch" @checked(($values['enable_hook_log'] ?? '0') === '1')></div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <div class="bottom">
        <div class="button-container">
            <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save"><i class="fa fa-save" aria-hidden="true"></i> 保存设置</button>
        </div>
    </div>
</form>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'element', 'layer', 'jquery'], function () {
    var $ = layui.jquery;
    var form = layui.form;
    var element = layui.element;
    var layer = layui.layer;
    var submitting = false;

    // 隐藏面板内的 select / switch 首次渲染时宽度取不到，切到该面板后重渲染一次
    element.on('tab(settingsTab)', function () {
        form.render(null, 'settingForm');
    });

    // 地图厂商：只显示当前所选默认厂商的密钥表单（隐藏面板仍在表单内，保存时字段一并提交）
    var providerPanels = document.querySelectorAll('.provider-panel');
    function switchProvider(provider) {
        providerPanels.forEach(function (panel) {
            panel.classList.toggle('is-active', panel.getAttribute('data-provider') === provider);
        });
    }
    form.on('select(provider)', function (data) {
        switchProvider(data.value);
    });
    switchProvider(@json($currentProvider));

    /** 解析后端 message；401 已由 statusCode 处理，避免重复弹窗。 */
    function showError(xhr) {
        if (xhr && xhr.status === 401) { return; }
        var message = '请求失败，请稍后重试';
        try {
            var body = JSON.parse((xhr && xhr.responseText) || '{}');
            message = body.message || body.msg || message;
        } catch (e) { /* 非 JSON 响应沿用默认提示 */ }
        layer.msg(message, { icon: 2 });
    }

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { top.location.href = '/admin/login'; } }
    });

    layui.form.on('submit(save)', function (data) {
        if (submitting) { return false; }
        submitting = true;
        var loadIndex = layer.load(2);
        // data.field 取自整个 form，三个 Tab 面板的字段一并收集，不存在漏交
        var payload = data.field;

        // 开关未勾选时不会被 serialize 收集，按 :checked 显式转 '1'/'0'
        var switchFields = ['allow_embed', 'user_enabled', 'server_api_enabled', 'enable_hook_log'];
        switchFields.forEach(function (key) {
            payload[key] = $('input[name="' + key + '"]').prop('checked') ? '1' : '0';
        });

        $.ajax({
            url: '/admin/cmspro/maps/api/settings',
            type: 'PUT',
            data: payload,
            success: function (res) {
                layer.close(loadIndex);
                submitting = false;
                layer.msg(res.message || (res.code === 0 ? '保存成功' : '保存失败'), { icon: res.code === 0 ? 1 : 2 });
            },
            error: function (xhr) {
                layer.close(loadIndex);
                submitting = false;
                showError(xhr);
            }
        });
        return false;
    });
});
</script>
</body>
</html>
