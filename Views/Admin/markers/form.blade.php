@php
    // 后台与用户端「我的点位」共用本表单：用户端通过下列变量切换接口地址与权限相关能力
    $formPermissions = $formPermissions ?? true;
    $formCanUploadImage = $formCanUploadImage ?? true;
    $formApiBase = $formApiBase ?? '/admin/cmspro/maps/api/markers';
    $formLoginUrl = $formLoginUrl ?? '/admin/login';
    $formTableId = $formTableId ?? 'marker-table';
    $formCancelUrl = $formCancelUrl ?? '/admin/cmspro/maps/markers';
    $formTitle = $formTitle ?? '标注表单';
@endphp
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $formTitle }}</title>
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

        /* 表单 Tab 分组：地图信息 / 标注信息 同属一个表单，保存时整表字段一起提交。
           不能给容器加 overflow: hidden，否则会裁剪下拉列表等浮层 */
        .cmspro-maps-form .layui-tab { margin: 0; }
        .cmspro-maps-tab { background: #fff; border: 1px solid var(--cmspro-maps-border); border-radius: var(--cmspro-maps-radius); overflow: visible; }
        .cmspro-maps-tab > .layui-tab-title { padding-left: 5px; background: var(--cmspro-maps-bg); border-radius: var(--cmspro-maps-radius) var(--cmspro-maps-radius) 0 0; }
        .cmspro-maps-tab > .layui-tab-title li { min-width: 0; }
        .cmspro-maps-tab > .layui-tab-title li i { margin-right: 5px; }
        .cmspro-maps-tab > .layui-tab-content { padding: 18px 15px; }
        .cmspro-maps-tab > .layui-tab-content > .layui-tab-item > .layui-form-item:last-child { margin-bottom: 0; }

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

        /* 经度 / 纬度 同一行：两格等分自适应，窄屏自动换行 */
        .cmspro-maps-inline-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; }
        .cmspro-maps-inline-row .cmspro-maps-cell { display: flex; align-items: center; flex: 1 1 180px; min-width: 0; }
        .cmspro-maps-form .cmspro-maps-inline-row .layui-form-label { width: auto; flex: none; padding: 9px 8px; }
        .cmspro-maps-inline-row .cmspro-maps-control { flex: 1; min-width: 0; }

        /* 地图选点上方：关键词搜索栏与搜索结果下拉列表 */
        .cmspro-maps-search { display: flex; gap: 8px; }
        .cmspro-maps-search .layui-input { flex: 1; min-width: 0; }
        .cmspro-maps-search .layui-btn { flex: none; }
        .cmspro-maps-search-results {
            margin: 8px 0 0; padding: 0; list-style: none; max-height: 220px; overflow-y: auto;
            border: 1px solid var(--cmspro-maps-border); border-radius: var(--cmspro-maps-radius); background: #fff;
        }
        .cmspro-maps-search-results[hidden] { display: none; }
        .cmspro-maps-search-results li { padding: 8px 12px; cursor: pointer; border-bottom: 1px solid var(--cmspro-maps-border); line-height: 1.5; }
        .cmspro-maps-search-results li:last-child { border-bottom: none; }
        .cmspro-maps-search-results li:hover,
        .cmspro-maps-search-results li:focus { background: var(--cmspro-maps-bg); outline: none; }
        .cmspro-maps-result-name { display: block; font-size: 13px; color: #333; }
        .cmspro-maps-result-address { display: block; font-size: 12px; color: var(--cmspro-maps-text); }

        /* 信息窗图片：地址输入 + 上传按钮 + 缩略图预览 */
        .cmspro-maps-upload-row { display: flex; gap: 8px; }
        .cmspro-maps-upload-row .layui-input { flex: 1; min-width: 0; }
        .cmspro-maps-upload-row .layui-btn { flex: none; }
        .cmspro-maps-upload-preview { margin-top: 10px; display: flex; align-items: center; gap: 10px; }
        .cmspro-maps-upload-preview[hidden] { display: none; }
        .cmspro-maps-upload-preview img {
            display: block; max-width: 220px; max-height: 120px;
            border: 1px solid var(--cmspro-maps-border); border-radius: var(--cmspro-maps-radius);
            background: var(--cmspro-maps-bg); object-fit: cover;
        }
    </style>
    @if ($formPermissions)
        @include('admin.partials.permission-script')
    @endif
</head>
<body>
<form class="layui-form cmspro-maps-form" lay-filter="markerForm">
    <input type="hidden" id="id" name="id" value="{{ $id }}">
    <div class="layui-row">
        <div class="layui-tab layui-tab-brief cmspro-maps-tab" lay-filter="markerTab">
            <ul class="layui-tab-title">
                <li class="layui-this"><i class="fa fa-map-o" aria-hidden="true"></i> 地图信息</li>
                <li><i class="fa fa-tags" aria-hidden="true"></i> 标注信息</li>
            </ul>
            <div class="layui-tab-content">
                {{-- 地图信息：经度 / 纬度 同行 → 地点搜索 → 地图选点 --}}
                <div class="layui-tab-item layui-show">
                    <div class="layui-form-item cmspro-maps-inline-row">
                        <div class="cmspro-maps-cell">
                            <label class="layui-form-label" for="lng">经度 <span class="cmspro-maps-required" aria-hidden="true">*</span></label>
                            <div class="cmspro-maps-control"><input type="text" name="lng" id="lng" lay-verify="required" autocomplete="off" class="layui-input" placeholder="请输入 GCJ-02 经度"></div>
                        </div>
                        <div class="cmspro-maps-cell">
                            <label class="layui-form-label" for="lat">纬度 <span class="cmspro-maps-required" aria-hidden="true">*</span></label>
                            <div class="cmspro-maps-control"><input type="text" name="lat" id="lat" lay-verify="required" autocomplete="off" class="layui-input" placeholder="请输入 GCJ-02 纬度"></div>
                        </div>
                    </div>
                    {{-- 地点搜索：直接调用所选厂商前端 JS SDK 的地点检索，选中结果后回填经纬度并在地图上定位 --}}
                    <div class="layui-form-item">
                        <label class="layui-form-label" for="mapKeyword">地点搜索</label>
                        <div class="layui-input-block">
                            <div class="cmspro-maps-search">
                                <input type="text" id="mapKeyword" class="layui-input" autocomplete="off" aria-label="地点关键词" placeholder="输入地点名称或地址，回车或点击搜索">
                                <button type="button" class="layui-btn layui-btn-normal" id="btnMapSearch"><i class="fa fa-search" aria-hidden="true"></i> 搜索</button>
                            </div>
                            <ul class="cmspro-maps-search-results" id="mapSearchResults" role="listbox" aria-label="地点搜索结果" hidden></ul>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">地图选点</label>
                        <div class="layui-input-block">
                            <div class="cmspro-maps-picker-hint">可通过上方关键词搜索选择地点并自动回填经纬度，也可直接在地图上单击选点（自动转换为内部 GCJ-02 坐标）</div>
                            <div id="marker-picker" class="cmspro-maps-container cmspro-maps-picker" aria-label="地图选点区域"></div>
                        </div>
                    </div>
                </div>
                {{-- 标注信息：除经纬度与选点外的全部标注字段 --}}
                <div class="layui-tab-item">
                    <div class="layui-form-item">
                        <label class="layui-form-label" for="title">标注名称 <span class="cmspro-maps-required" aria-hidden="true">*</span></label>
                        <div class="layui-input-block"><input type="text" name="title" id="title" lay-verify="required" autocomplete="off" class="layui-input" maxlength="120" placeholder="请输入标注名称"></div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label" for="category_id">分类</label>
                        <div class="layui-input-block">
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
                        <div class="layui-input-block">
                            <div class="cmspro-maps-upload-row">
                                <input type="text" name="image" id="image" autocomplete="off" class="layui-input" maxlength="255" placeholder="请输入 http(s) 或本站 /uploads/ 开头的图片地址">
                                @if ($formCanUploadImage)
                                    <button type="button" class="layui-btn layui-btn-normal" id="btnUploadImage"><i class="fa fa-upload" aria-hidden="true"></i> 上传图片</button>
                                    <button type="button" class="layui-btn layui-btn-primary" id="btnPickImage"><i class="fa fa-picture-o" aria-hidden="true"></i> 选择图片</button>
                                    <input type="file" id="imageFileInput" accept="image/*" hidden>
                                @endif
                            </div>
                            <div class="cmspro-maps-upload-preview" id="imagePreviewBox" hidden>
                                <img id="imagePreview" src="" alt="信息窗图片预览">
                                <button type="button" class="layui-btn layui-btn-primary layui-btn-xs" id="btnRemoveImage"><i class="fa fa-trash" aria-hidden="true"></i> 移除</button>
                            </div>
                        </div>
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
            </div>
        </div>
    </div>
    <div class="bottom">
        <div class="button-container">
            <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSave" lay-submit lay-filter="save"><i class="fa fa-check" aria-hidden="true"></i> 提交</button>
            <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCancel"><i class="fa fa-times" aria-hidden="true"></i> 取消</button>
        </div>
    </div>
</form>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('apps/cmspro.maps/js/cmspro-maps.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery', 'element'], function () {
    var $ = layui.jquery;
    var form = layui.form;
    var layer = layui.layer;
    var element = layui.element;
    var id = $('#id').val();
    var submitting = false;
    var searching = false;
    var searchResults = [];
    var API_BASE = @json($formApiBase, JSON_UNESCAPED_SLASHES);
    var LOGIN_URL = @json($formLoginUrl, JSON_UNESCAPED_SLASHES);
    var TABLE_ID = @json($formTableId, JSON_UNESCAPED_SLASHES);
    var CANCEL_URL = @json($formCancelUrl, JSON_UNESCAPED_SLASHES);

    /** 去除首尾空白。 */
    function trimText(value) {
        return String(value === null || value === undefined ? '' : value).replace(/^\s+|\s+$/g, '');
    }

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

    /** 隐藏 iframe 前刷新父页表格；非 iframe 打开时回到列表页。 */
    function closeFrame() {
        var inFrame = window.parent && window.parent !== window;
        if (inFrame && parent.layui && parent.layui.table) {
            parent.layui.table.reload(TABLE_ID);
        }
        if (inFrame && parent.layer && typeof parent.layer.getFrameIndex === 'function') {
            var index = parent.layer.getFrameIndex(window.name);
            if (index !== undefined && index !== null) {
                parent.layer.close(index);
                return;
            }
        }
        window.location.href = CANCEL_URL;
    }

    /** 同步信息窗图片预览：支持 http(s) 地址与附件管理返回的本站根路径（/uploads/...），空值或非法协议隐藏预览。 */
    function syncImagePreview() {
        var url = trimText($('#image').val());
        var box = document.getElementById('imagePreviewBox');
        var img = document.getElementById('imagePreview');
        if (/^(https?:\/\/|\/(?!\/))/i.test(url) && !/[\s"'<>\\]/.test(url)) {
            img.src = url;
            box.hidden = false;
        } else {
            img.removeAttribute('src');
            box.hidden = true;
        }
    }

    /** 从系统附件管理选择图片：打开框架附件选择器（picker=1），回传地址后回填并刷新预览。 */
    function pickImageFromAttachment() {
        var hostLayer = (parent && parent.layer) ? parent.layer : layer;
        if (!hostLayer || typeof hostLayer.open !== 'function') {
            layer.msg('当前页面无法打开附件选择器', { icon: 2 });
            return;
        }
        sessionStorage.removeItem('selectedAttachmentUrl');
        sessionStorage.removeItem('selectedAttachmentUrls');
        hostLayer.open({
            type: 2,
            title: '从附件管理选择图片',
            area: ['90%', '80%'],
            maxmin: true,
            success: function (layero, idx) {
                if (typeof hostLayer.full === 'function') {
                    hostLayer.full(idx);
                }
            },
            content: '/admin/attachment?picker=1',
            end: function () {
                var url = sessionStorage.getItem('selectedAttachmentUrl') || '';
                sessionStorage.removeItem('selectedAttachmentUrl');
                sessionStorage.removeItem('selectedAttachmentUrls');
                if (url) {
                    $('#image').val(url);
                    syncImagePreview();
                    layer.msg('已选择图片', { icon: 1, time: 1000 });
                }
            }
        });
    }

    /** 上传信息窗图片：走系统附件上传接口，成功后回填地址并刷新预览。 */
    function uploadImage(fileInput) {
        var files = fileInput.files;
        if (!files || files.length === 0) { return; }
        var file = files[0];
        if (!/^image\//i.test(file.type || '')) {
            layer.msg('请选择图片文件', { icon: 2 });
            fileInput.value = '';
            return;
        }
        var formData = new FormData();
        formData.append('files[]', file);
        var loadIndex = layer.load(2);
        $.ajax({
            url: @if ($formCanUploadImage) '/api/admin/attachments/upload' @else '' @endif,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                var success = (res && res.data && res.data.success) || [];
                if (res && res.code === 0 && success.length > 0 && success[0].url) {
                    $('#image').val(success[0].url);
                    syncImagePreview();
                    layer.msg('上传成功', { icon: 1, time: 1000 });
                    return;
                }
                var failed = (res && res.data && res.data.failed) || [];
                layer.msg((failed[0] && failed[0].message) || (res && res.message) || '上传失败', { icon: 2, time: 2000 });
            },
            error: function (xhr) {
                showError(xhr);
            },
            complete: function () {
                layer.close(loadIndex);
                fileInput.value = ''; // 清空选择，允许重复上传同一文件
            }
        });
    }

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () { top.location.href = LOGIN_URL; }
        }
    });

    form.on('select(colorSelect)', syncColorPreview);
    form.render('select');
    syncColorPreview();
    syncImagePreview();

    $('#image').on('input change', syncImagePreview);
    $('#imagePreview').on('error', function () {
        $('#imagePreviewBox').prop('hidden', true);
    });
    $('#btnUploadImage').on('click', function () {
        $('#imageFileInput').trigger('click');
    });
    $('#btnPickImage').on('click', pickImageFromAttachment);
    $('#imageFileInput').on('change', function () {
        uploadImage(this);
    });
    $('#btnRemoveImage').on('click', function () {
        $('#image').val('');
        syncImagePreview();
    });

    // 切到「标注信息」Tab 时重新渲染下拉，避免隐藏状态下渲染的控件宽度异常
    element.on('tab(markerTab)', function () {
        form.render(null, 'markerForm');
        syncColorPreview();
    });

    if (id && id !== '0') {
        $.get(API_BASE + '/' + id, function (res) {
            if (res.code === 0) {
                form.val('markerForm', res.data);
                form.render('select');
                syncColorPreview();
                syncImagePreview();
            }
        }).fail(function (xhr) { showError(xhr); });
    }

    var mapConfig = @json($mapConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    var pickCtx = null;
    CmsproMaps.pick(document.getElementById('marker-picker'), mapConfig, function (lng, lat) {
        $('#lng').val(lng.toFixed(6));
        $('#lat').val(lat.toFixed(6));
        clearSearchResults();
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

    /** 清空搜索结果列表。 */
    function clearSearchResults() {
        searchResults = [];
        var list = document.getElementById('mapSearchResults');
        list.innerHTML = '';
        list.hidden = true;
    }

    /** 渲染搜索结果下拉列表（使用 textContent 写入，避免厂商返回文本被当作 HTML 解析）。 */
    function renderSearchResults(list) {
        searchResults = list;
        var host = document.getElementById('mapSearchResults');
        host.innerHTML = '';
        list.forEach(function (item, index) {
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.setAttribute('tabindex', '0');
            li.setAttribute('data-index', String(index));

            var name = document.createElement('span');
            name.className = 'cmspro-maps-result-name';
            name.textContent = item.name || item.address || '未命名地点';
            li.appendChild(name);

            if (item.address) {
                var address = document.createElement('span');
                address.className = 'cmspro-maps-result-address';
                address.textContent = item.address;
                li.appendChild(address);
            }
            host.appendChild(li);
        });
        host.hidden = list.length === 0;
    }

    /** 选中某条搜索结果：回填经纬度、定位地图并收起列表。 */
    function chooseSearchResult(index) {
        var item = searchResults[index];
        if (!item) { return; }
        var lng = Number(item.lng);
        var lat = Number(item.lat);
        if (!isFinite(lng) || !isFinite(lat)) { return; }
        $('#lng').val(lng.toFixed(6));
        $('#lat').val(lat.toFixed(6));
        locateOnMap(lng, lat);
        $('#mapKeyword').val(item.name || item.address || '');
        clearSearchResults();
        layer.msg('已定位：' + (item.address || item.name || '所选地点'), { icon: 1, time: 1500 });
    }

    /** 关键词搜索：直接调用所选厂商前端 JS SDK 的地点检索（腾讯 / 高德 / 百度），不经过服务端代理。 */
    function searchLocation() {
        var keyword = trimText($('#mapKeyword').val());
        if (!keyword) {
            layer.msg('请输入地点名称或地址', { icon: 0 });
            $('#mapKeyword').trigger('focus');
            return;
        }
        if (!mapConfig || !mapConfig.configured || !mapConfig.sdkUrl) {
            layer.msg('请先在应用设置中填写当前地图厂商的浏览器端密钥', { icon: 2 });
            return;
        }
        if (!pickCtx || typeof pickCtx.search !== 'function') {
            layer.msg('地图尚未加载完成，请稍候片刻再试', { icon: 0 });
            return;
        }
        if (searching) { return; }
        searching = true;
        var loadIndex = layer.load(2);
        pickCtx.search(keyword).then(function (list) {
            layer.close(loadIndex);
            searching = false;
            if (!list || list.length === 0) {
                clearSearchResults();
                layer.msg('未找到匹配的地点，请换个关键词试试', { icon: 0 });
                return;
            }
            renderSearchResults(list);
            layer.msg('找到 ' + list.length + ' 个地点，请点击选择', { icon: 1, time: 1200 });
        }).catch(function (error) {
            layer.close(loadIndex);
            searching = false;
            clearSearchResults();
            layer.msg((error && error.message) || '地点搜索失败，请稍后重试', { icon: 2 });
        });
    }

    $('#btnMapSearch').on('click', searchLocation);
    $('#mapKeyword').on('keydown', function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault(); // 回车只触发搜索，不提交整个表单
            searchLocation();
        }
    });
    $('#mapSearchResults').on('click', 'li', function () {
        chooseSearchResult(Number($(this).attr('data-index')));
    }).on('keydown', 'li', function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            chooseSearchResult(Number($(this).attr('data-index')));
        }
    });

    // 经纬度必填项在「地图信息」Tab：提交前若为空先切回该 Tab，保证校验提示可见
    $('#btnSave').on('click', function () {
        if (!trimText($('#lng').val()) || !trimText($('#lat').val())) {
            element.tabChange('markerTab', 0);
        }
    });

    form.on('submit(save)', function (data) {
        if (submitting) { return false; }
        // 兜底校验经纬度范围，避免把墨卡托米制坐标等非法值提交到后端才报错
        var checkLng = Number(trimText($('#lng').val()));
        var checkLat = Number(trimText($('#lat').val()));
        if (!isFinite(checkLng) || !isFinite(checkLat) || Math.abs(checkLng) > 180 || Math.abs(checkLat) > 90) {
            element.tabChange('markerTab', 0);
            layer.msg('经纬度超出有效范围，请在地图上重新选点或搜索定位', { icon: 2 });
            return false;
        }
        submitting = true;
        var loadIndex = layer.load(2);
        var isEdit = id && id !== '0';

        $.ajax({
            url: isEdit ? API_BASE + '/' + id : API_BASE,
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
        var inFrame = window.parent && window.parent !== window;
        if (inFrame && parent.layer && typeof parent.layer.getFrameIndex === 'function') {
            var index = parent.layer.getFrameIndex(window.name);
            if (index !== undefined && index !== null) {
                parent.layer.close(index);
                return;
            }
        }
        window.location.href = CANCEL_URL;
    });
});
</script>
</body>
</html>