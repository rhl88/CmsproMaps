<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>标注管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.maps/css/cmspro-maps.css') }}">
    <style>
        .cmspro-maps-title-link { color: var(--cmspro-maps-info); }
        .cmspro-maps-title-link:hover { text-decoration: underline; }
        .cmspro-maps-title-link:focus-visible { outline: 2px solid var(--cmspro-maps-info); outline-offset: 2px; }
        #btnCategory:focus-visible { outline: 2px solid var(--cmspro-maps-info); outline-offset: 2px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-header"><i class="fa fa-search" aria-hidden="true"></i> 搜索条件</div>
                <div class="layui-card-body">
                    <form class="layui-form" lay-filter="searchForm">
                        <div class="layui-inline">
                            <input type="text" name="keyword" aria-label="标注名称" placeholder="请输入标注名称" class="layui-input" style="width:180px;">
                        </div>
                        <div class="layui-inline">
                            <select name="category" id="category" aria-label="分类">
                                <option value="">全部</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category['id'] }}">{{ $category['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" class="layui-btn layui-btn-sm" id="btnSearch"><i class="fa fa-search" aria-hidden="true"></i> 搜索</button>
                        <div class="layui-inline" style="float:right;">
                            <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnCategory" data-permission="cmspro.maps.marker.view">
                                <i class="fa fa-tags" aria-hidden="true"></i> 分类管理
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-header"><i class="fa fa-map-marker" aria-hidden="true"></i> 标注列表</div>
                <div class="layui-card-body">
                    <table id="marker-table" lay-filter="marker-table"></table>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/html" id="toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add" data-permission="cmspro.maps.marker.create"><i class="fa fa-plus" aria-hidden="true"></i> 新增标注</button>
    <button class="layui-btn layui-btn-sm layui-btn-danger" lay-event="batchDelete" data-permission="cmspro.maps.marker.delete"><i class="fa fa-trash" aria-hidden="true"></i> 批量删除</button>
    <button class="layui-btn layui-btn-sm layui-btn-primary" lay-event="preview"><i class="fa fa-globe" aria-hidden="true"></i> 地图预览</button>
</script>

<script type="text/html" id="rowBar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit" data-permission="cmspro.maps.marker.update"><i class="fa fa-pencil" aria-hidden="true"></i> 编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del" data-permission="cmspro.maps.marker.delete"><i class="fa fa-trash" aria-hidden="true"></i> 删除</a>
@endverbatim
</script>

<script type="text/html" id="statusTpl">
@verbatim
    {{# if(d.status === 1){ }}<span class="layui-badge layui-bg-blue">启用</span>
    {{# } else { }}<span class="layui-badge layui-bg-gray">禁用</span>{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var $ = layui.jquery;
    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;
    var TABLE_ID = 'marker-table';
    var CATEGORY_OPTIONS_URL = '/admin/cmspro/maps/api/categories/options';
    var submitting = false;
    // 前台路径前缀取自设置页 access_path，禁止在前端硬编码 /cmspro-maps
    var FRONT_BASE = @json(rtrim(cmspro_maps_url(''), '/'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);

    /** 标注名称、分类名称与 URL 拼进 HTML 前统一转义，避免 XSS。 */
    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /** 解析后端返回的 message，避免硬编码「请求失败」；401 由 statusCode 统一处理。 */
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
        statusCode: {
            401: function () {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                    top.location.href = '/admin/login';
                });
            }
        }
    });

    function hidePermButtons() {
        $('[data-permission]').each(function () {
            var code = $(this).data('permission');
            if (!window.hasPermission || !window.hasPermission(code)) {
                $(this).hide();
            }
        });
    }

    /** 分类管理弹窗内增删改后同步刷新搜索下拉；当前筛选失效时回落「全部」。 */
    function refreshCategoryOptions() {
        $.get(CATEGORY_OPTIONS_URL, function (res) {
            if (res.code !== 0 || !Array.isArray(res.data)) { return; }
            var selected = $('#category').val() || '';
            var html = '<option value="">全部</option>';
            res.data.forEach(function (item) {
                html += '<option value="' + escapeHtml(item.id) + '">' + escapeHtml(item.name) + '</option>';
            });
            $('#category').html(html).val(selected);
            if (!$('#category').val()) { $('#category').val(''); }
            form.render('select');
        }).fail(function (xhr) { showError(xhr); });
    }

    var tableIns = table.render({
        elem: '#' + TABLE_ID,
        url: '/admin/cmspro/maps/api/markers',
        toolbar: '#toolbar',
        skin: false,
        request: { pageName: 'page', limitName: 'per_page' },
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30, 50, 100] },
        cols: [[
            { type: 'checkbox' },
            { field: 'id', title: 'ID', width: 80, sort: true },
            {
                field: 'title', title: '标注名称', minWidth: 140,
                templet: function (d) {
                    var url = FRONT_BASE + '/' + encodeURIComponent(d.id);
                    return '<a class="cmspro-maps-title-link" href="' + escapeHtml(url) + '"'
                        + ' target="_blank" rel="noopener noreferrer"'
                        + ' title="在前台查看该标注">' + escapeHtml(d.title) + '</a>';
                }
            },
            { field: 'category', title: '分类', width: 110 },
            { field: 'lng', title: '经度', width: 120 },
            { field: 'lat', title: '纬度', width: 120 },
            { field: 'address', title: '地址', minWidth: 160 },
            { field: 'creator_name', title: '添加人', width: 140 },
            { field: 'status', title: '状态', width: 90, templet: '#statusTpl' },
            { field: 'create_time', title: '创建时间', width: 170 },
            { title: '操作', width: 150, fixed: 'right', templet: '#rowBar' }
        ]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || '', count: res.count || 0, data: res.data || [] };
        },
        done: function () { hidePermButtons(); }
    });

    /** 新增 / 编辑后重新请求，保证新数据可见。 */
    function reloadTable() { table.reload(TABLE_ID); }

    /** 删除类操作优先用本地缓存更新，避免整表重载导致滚动位置跳顶。 */
    function removeRows(ids) {
        var cache = table.cache[TABLE_ID] || [];
        table.cache[TABLE_ID] = cache.filter(function (row) {
            return ids.indexOf(row.id) === -1;
        });
        table.reload(TABLE_ID, { data: table.cache[TABLE_ID] });
    }

    /** 删除请求统一处理 loading、防重复点击与错误提示。 */
    function requestDelete(options) {
        if (submitting) { return; }
        submitting = true;
        var loadIndex = layer.load(2);
        $.ajax({
            url: options.url,
            type: options.type,
            data: options.data,
            success: function (res) {
                layer.close(loadIndex);
                submitting = false;
                layer.msg(res.message || '删除完成', { icon: res.code === 0 ? 1 : 2 });
                if (res.code === 0) { removeRows(options.ids); }
            },
            error: function (xhr) {
                layer.close(loadIndex);
                submitting = false;
                showError(xhr);
            }
        });
    }

    $('#btnSearch').on('click', function () {
        var filters = form.val('searchForm');
        tableIns.reload({ where: { keyword: filters.keyword || '', category: filters.category || '' }, page: { curr: 1 } });
    });

    $('#btnCategory').on('click', function () {
        if (!window.hasPermission || !window.hasPermission('cmspro.maps.marker.view')) {
            layer.msg('无操作权限', { icon: 2, time: 1000 });
            return;
        }
        layer.open({
            type: 2, title: '分类管理', area: ['720px', '80%'],
            shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1,
            content: '/admin/cmspro/maps/categories',
            end: function () {
                refreshCategoryOptions();
                reloadTable();
            }
        });
    });

    table.on('toolbar(' + TABLE_ID + ')', function (obj) {
        if (obj.event === 'add') {
            layer.open({
                type: 2, title: '新增标注', area: ['780px', '92%'],
                shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1,
                content: '/admin/cmspro/maps/markers/create',
                end: function () { reloadTable(); }
            });
        } else if (obj.event === 'preview') {
            window.open('/admin/cmspro/maps/markers/preview');
        } else if (obj.event === 'batchDelete') {
            var checked = table.checkStatus(TABLE_ID).data;
            if (!checked.length) { layer.msg('请先选择标注', { icon: 0 }); return; }
            var ids = checked.map(function (row) { return row.id; });
            layer.confirm('确定删除选中的 ' + ids.length + ' 条标注？', { icon: 3, title: '操作确认' }, function (index) {
                layer.close(index);
                requestDelete({ url: '/admin/cmspro/maps/api/markers/batch-delete', type: 'POST', data: { ids: ids }, ids: ids });
            });
        }
    });

    table.on('tool(' + TABLE_ID + ')', function (obj) {
        if (obj.event === 'edit') {
            layer.open({
                type: 2, title: '编辑标注', area: ['780px', '92%'],
                shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1,
                content: '/admin/cmspro/maps/markers/' + obj.data.id + '/edit',
                end: function () { reloadTable(); }
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除标注「' + obj.data.title + '」？', { icon: 3, title: '操作确认' }, function (index) {
                layer.close(index);
                requestDelete({ url: '/admin/cmspro/maps/api/markers/' + obj.data.id, type: 'DELETE', ids: [obj.data.id] });
            });
        }
    });

    hidePermButtons();
});
</script>
</body>
</html>
