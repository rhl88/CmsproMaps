<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>标注表单</title>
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
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px 15px 24px; margin: 0; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid var(--cmspro-maps-border); text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .cmspro-maps-required { color: var(--cmspro-maps-danger); }

        /* 布局修复：固定标签宽度、给控件留白并清除浮动，避免长标签文字被输入框压住 */
        .cmspro-maps-form .layui-form-item { margin-bottom: 18px; clear: both; }
        .cmspro-maps-form .layui-form-item::after { content: ''; display: block; clear: both; }
        .cmspro-maps-form .layui-form-label { width: 110px; white-space: nowrap; }
        .cmspro-maps-form .layui-input-block { margin-left: 120px; left: 0; min-height: 38px; }

        /* 颜色下拉旁的色块与色值实时反馈 */
        .cmspro-maps-color-field > .layui-form-select { display: inline-block; width: 220px; vertical-align: middle; }
        .cmspro-maps-color-field > select.layui-input { width: 220px; }
        .cmspro-maps-color-preview {
            display: inline-block; width: 20px; height: 20px; margin-left: 10px;
            border: 1px solid var(--cmspro-maps-border); border-radius: 3px;
            vertical-align: middle; background-color: var(--cmspro-maps-info);
        }
        .cmspro-maps-color-value {
            display: inline-block; margin-left: 8px; font-size: 12px;
            color: var(--cmspro-maps-text); vertical-align: middle;
        }
        .cmspro-maps-color-preview:focus-visible { outline: 2px solid var(--cmspro-maps-info); outline-offset: 2px; }

        /* 分类 / 经度 / 纬度 同一行：三格等分自适应，窄屏自动换行 */
        .cmspro-maps-inline-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; }
        .cmspro-maps-inline-row .cmspro-maps-cell { display: flex; align-items: center; flex: 1 1 180px; min-width: 0; }
        .cmspro-maps-form .cmspro-maps-inline-row .layui-form-label { width: auto; flex: none; padding: 9px 8px; }
        .cmspro-maps-inline-row .cmspro-maps-control { flex: 1; min-width: 0; }

        /* 地图选点上方：关键词搜索栏 */
        .cmspro-maps-search { display: flex; gap: 8px; }
        .cmspro-maps-search .layui-input { flex: 1; min-width: 0; }
        .cmspro-maps-search .layui-btn { flex: none; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<form class="layui-form cmspro-maps-form" lay-filter="markerForm">
    <input type="hidden" id="id" name="id" value="{{ $id }}">
    <div class="layui-row">
        <div class="layui-form-item">
            <label class="layui-form-label" for="title">标注名称 <span class="cmspro-maps-required" aria-hidden="true">*</span></label>
            <div class="layui-input-block"><input type="text" name="title" id="title" lay-verify="required" autocomplete="off" class="layui-input" maxlength="120" placeholder="请输入标注名称"></div>
        </div>
        {{-- 分类 / 经度 / 纬度 同一行显示 --}}
        <div class="layui-form-item cmspro-maps-inline-row">
            <div class="cmspro-maps-cell">
                <label class="layui-form-label" for="category_id">分类</label>
                <div class="cmspro-maps-control">
                    <select name="category_id" id="category_id" aria-label="分类">
                        <option value="">请选择分类</option>
                        @foreach ($categories as $category)
                            @if ((int) $category['id'] === (int) $selectedCategoryId)
                                <option value="{{ $category['id'] }}" selected>{{ $category['name'] }}</option>
                            @else
                                <option value="{{ $category['id'] }}">{{ $category['name'] }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="cmspro-maps-cell">
                <label class="layui-form-label" for="lng">经度 <span class="cmspro-maps-required" aria-hidden="true">*</span></label>
                <div class="cmspro-maps-control"><input type="text" name="lng" id="lng" lay-verify="required" autocomplete="off" class="layui-input" placeholder="请输入 GCJ-02 经度"></div>
            </div>
            <div class="cmspro-maps-cell">
                <label class="layui-form-label" for="lat">纬度 <span class="cmspro-maps-required" aria-hidden="true">*</span></label>
                <div class="cmspro-maps-control"><input type="text" name="lat" id="lat" lay-verify="required" autocomplete="off" class="layui-input" placeholder="请输入 GCJ-02 纬度"></div>
            </div>
        </div>
        {{-- 地图选点上方：关键词搜索框，搜索后回填经纬度并在地图上定位 --}}
        <div class="layui-form-item">
            <label class="layui-form-label" for="mapKeyword">地点搜索</label>
            <div class="layui-input-block">
                <div class="cmspro-maps-search">
                    <input type="text" id="mapKeyword" class="layui-input" autocomplete="off" aria-label="地点关键词" placeholder="输入地点名称或地址，回车或点击搜索定位">
                    <button type="button" class="layui-btn layui-btn-normal" id="btnMapSearch"><i class="fa fa-search" aria-hidden="true"></i> 搜索</button>
                </div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">地图选点</label>
            <div class="layui-input-block">
                <div class="cmspro-maps-picker-hint">可先在上方搜索地点定位并回填经纬度，也可直接在地图上单击选点（自动转换为内部 GCJ-02 坐标）</div>
                <div id="marker-picker" class="cmspro-maps-container cmspro-maps-picker" aria-label="地图选点区域"></div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="address">详细地址</label>
            <div class="layui-input-block"><input type="text" name="address" id="address" autocomplete="off" class="layui-input" maxlength="255" placeholder="请输入详细地址"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="contact">联系人</label>
            <div class="layui-input-block"><input type="text" name="contact" id="contact" autocomplete="off" class="layui-input" maxlength="50" placeholder="请输入联系人"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="phone">联系电话</label>
            <div class="layui-input-block"><input type="text" name="phone" id="phone" autocomplete="off" class="layui-input" maxlength="30" placeholder="请输入联系电话"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="image">信息窗图片</label>
            <div class="layui-input-block"><input type="text" name="image" id="image" autocomplete="off" class="layui-input" maxlength="255" placeholder="请输入 http(s) 图片地址"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="summary">信息窗简介</label>
            <div class="layui-input-block"><textarea name="summary" id="summary" class="layui-textarea" maxlength="500" placeholder="请输入信息窗简介"></textarea></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="link_url">跳转链接</label>
            <div class="layui-input-block"><input type="text" name="link_url" id="link_url" autocomplete="off" class="layui-input" maxlength="255" placeholder="请输入以 http(s) 开头的链接"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="extra">附加文本</label>
            <div class="layui-input-block"><input type="text" name="extra" id="extra" autocomplete="off" class="layui-input" maxlength="1000" placeholder="请输入附加文本"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="icon">标注图标</label>
            <div class="layui-input-block">
                <select name="icon" id="icon" aria-label="标注图标">
                    @foreach ($iconOptions as $option)
                        @if ($option['value'] === $selectedIcon)
                            <option value="{{ $option['value'] }}" selected>{{ $option['label'] }}</option>
                        @else
                            <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="color">标注颜色</label>
            <div class="layui-input-block cmspro-maps-color-field">
                <select name="color" id="color" aria-label="标注颜色" lay-filter="colorSelect">
                    @foreach ($colorOptions as $option)
                        @if ($option['value'] === $selectedColor)
                            <option value="{{ $option['value'] }}" selected>{{ $option['label'] }}</option>
                        @else
                            <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                        @endif
                    @endforeach
                </select>
                <span class="cmspro-maps-color-preview" id="colorPreview" aria-hidden="true"></span>
                <span class="cmspro-maps-color-value" id="colorValue"></span>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="status">状态</label>
            <div class="layui-input-block">
                <select name="status" id="status">
                    <option value="1">启用</option>
                    <option value="0">禁用</option>
                </select>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="sort">排序</label>
            <div class="layui-input-block"><input type="number" name="sort" id="sort" class="layui-input" value="0"></div>
        </div>
    </div>
    <div class="bottom">
        <div class="button-container">
            <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save"><i class="fa fa-check" aria-hidden="true"></i> 提交</button>
            <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCancel"><i class="fa fa-times" aria-hidden="true"></i> 取消</button>
        </div>
    </div>
</form>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('apps/cmspro.maps/js/cmspro-maps.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var $ = layui.jquery;
    var form = layui.form;
    var layer = layui.layer;
    var id = $('#id').val();
    var submitting = false;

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

    /** 颜色下拉旁的色块与色值随选择实时更新。 */
    function syncColorPreview() {
        var value = $('#color').val() || '#1e9fff';
        $('#colorPreview').css('background-color', value);
        $('#colorValue').text(value);
    }

    /** 关闭 iframe 前刷新父页表格，parent.layui.table 可能不存在需兜底。 */
    function closeFrame() {
        if (parent.layui && parent.layui.table) {
            parent.layui.table.reload('marker-table');
        }
        var index = parent.layer.getFrameIndex(window.name);
        parent.layer.close(index);
    }

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () { top.location.href = '/admin/login'; }
        }
    });

    form.on('select(colorSelect)', syncColorPreview);
    form.render('select');
    syncColorPreview();

    if (id && id !== '0') {
        $.get('/admin/cmspro/maps/api/markers/' + id, function (res) {
            if (res.code === 0) {
                form.val('markerForm', res.data);
                form.render('select');
                syncColorPreview();
            }
        }).fail(function (xhr) { showError(xhr); });
    }

    var mapConfig = @json($mapConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    var pickCtx = null;
    var searching = false;
    CmsproMaps.pick(document.getElementById('marker-picker'), mapConfig, function (lng, lat) {
        $('#lng').val(lng.toFixed(6));
        $('#lat').val(lat.toFixed(6));
        layer.msg('已选取坐标', { icon: 1, time: 800 });
    }).then(function (ctx) {
        pickCtx = ctx;
    });

    /** 按内部 GCJ-02 坐标把选点地图定位并放置标记；地图未就绪时静默跳过，不影响经纬度回填。 */
    function locateOnMap(lng, lat) {
        if (pickCtx && typeof pickCtx.locate === 'function') {
            try {
                pickCtx.locate(lng, lat);
            } catch (e) { /* 定位标记绘制失败不影响经纬度回填 */ }
        }
    }

    /** 关键词搜索：经服务端地理编码代理取坐标，回填经纬度并在地图上定位。 */
    function searchLocation() {
        var keyword = String($('#mapKeyword').val() || '').replace(/^\s+|\s+$/g, '');
        if (!keyword) {
            layer.msg('请输入地点名称或地址', { icon: 0 });
            $('#mapKeyword').trigger('focus');
            return;
        }
        if (searching) { return; }
        searching = true;
        var loadIndex = layer.load(2);
        $.ajax({
            url: mapConfig.geocodeUrl,
            type: 'GET',
            dataType: 'json',
            data: { address: keyword },
            success: function (res) {
                if (!res || res.code !== 0 || !res.data) {
                    layer.msg((res && res.message) || '未找到匹配的地点', { icon: 2 });
                    return;
                }
                var lng = Number(res.data.lng);
                var lat = Number(res.data.lat);
                if (!isFinite(lng) || !isFinite(lat) || (lng === 0 && lat === 0)) {
                    layer.msg('未找到该地点的有效坐标', { icon: 2 });
                    return;
                }
                $('#lng').val(lng.toFixed(6));
                $('#lat').val(lat.toFixed(6));
                locateOnMap(lng, lat);
                layer.msg('已定位：' + (res.data.formatted_address || keyword), { icon: 1, time: 1500 });
            },
            error: function (xhr) {
                showError(xhr);
            },
            complete: function () {
                layer.close(loadIndex);
                searching = false;
            }
        });
    }

    $('#btnMapSearch').on('click', searchLocation);
    $('#mapKeyword').on('keydown', function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault(); // 回车只触发搜索，不提交整个表单
            searchLocation();
        }
    });

    form.on('submit(save)', function (data) {
        if (submitting) { return false; }
        submitting = true;
        var loadIndex = layer.load(2);
        var isEdit = id && id !== '0';

        $.ajax({
            url: isEdit ? '/admin/cmspro/maps/api/markers/' + id : '/admin/cmspro/maps/api/markers',
            type: isEdit ? 'PUT' : 'POST',
            data: data.field,
            success: function (res) {
                layer.close(loadIndex);
                submitting = false;
                if (res.code === 0) {
                    layer.msg(res.message || '保存成功', { icon: 1, time: 1000 }, closeFrame);
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2 });
                }
            },
            error: function (xhr) {
                layer.close(loadIndex);
                submitting = false;
                showError(xhr);
            }
        });
        return false;
    });

    $('#btnCancel').on('click', function () {
        var index = parent.layer.getFrameIndex(window.name);
        parent.layer.close(index);
    });
});
</script>
</body>
</html>
