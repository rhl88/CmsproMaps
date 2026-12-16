<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的点位</title>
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
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-header"><i class="fa fa-search" aria-hidden="true"></i> 搜索条件</div>
                <div class="layui-card-body">
                    <form class="layui-form" lay-filter="userSearchForm" onsubmit="return false;">
                        <div class="layui-inline">
                            <input type="text" name="keyword" id="userKeyword" aria-label="标注名称" placeholder="请输入标注名称" class="layui-input" style="width:180px;">
                        </div>
                        <button type="button" class="layui-btn layui-btn-sm" id="btnUserSearch"><i class="fa fa-search" aria-hidden="true"></i> 搜索</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-header"><i class="fa fa-map-marker" aria-hidden="true"></i> 我的点位</div>
                <div class="layui-card-body">
                    <table id="user-marker-table" lay-filter="user-marker-table"></table>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/html" id="userMarkerToolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus" aria-hidden="true"></i> 新建点位</button>
</script>

<script type="text/html" id="userRowBar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit"><i class="fa fa-pencil" aria-hidden="true"></i> 编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del"><i class="fa fa-trash" aria-hidden="true"></i> 删除</a>
@endverbatim
</script>

<script type="text/html" id="userStatusTpl">
@verbatim
    {{# if(d.status === 1){ }}<span class="layui-badge layui-bg-blue">启用</span>
    {{# } else { }}<span class="layui-badge layui-bg-gray">禁用</span>{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'layer', 'jquery'], function () {
    var $ = layui.jquery;
    var table = layui.table;
    var layer = layui.layer;
    var TABLE_ID = 'user-marker-table';
    var submitting = false;
    // 前台路径前缀取自设置页 access_path，禁止硬编码 /cmspro-maps
    var FRONT_BASE = @json(rtrim(cmspro_maps_url(''), '/'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);

    /** 标注名称与 URL 拼进 HTML 前统一转义，避免 XSS。 */
    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /** 解析后端 message，401 由 statusCode 统一处理。 */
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
                    top.location.href = '/user/login';
                });
            }
        }
    });

    var tableIns = table.render({
        elem: '#' + TABLE_ID,
        url: '/user/cmspro/maps/api/markers',
        toolbar: '#userMarkerToolbar',
        defaultToolbar: [],
        skin: false,
        request: { pageName: 'page', limitName: 'per_page' },
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30, 50, 100] },
        cols: [[
            { field: 'id', title: 'ID', width: 80 },
            { field: 'title', title: '标注名称', minWidth: 160, templet: function (d) {
                var url = FRONT_BASE + '/' + encodeURIComponent(d.id);
                return '<a class="cmspro-maps-title-link" href="' + escapeHtml(url) + '"'
                    + ' target="_blank" rel="noopener noreferrer"'
                    + ' title="在前台查看该点位">' + escapeHtml(d.title) + '</a>';
            } },
            { field: 'category', title: '分类', width: 110 },
            { field: 'address', title: '地址', minWidth: 180 },
            { field: 'status', title: '状态', width: 90, templet: '#userStatusTpl' },
            { field: 'create_time', title: '创建时间', width: 170 },
            { title: '操作', width: 150, fixed: 'right', templet: '#userRowBar' }
        ]],
        parseData: function (res) {
            if (res.code !== 0) {
                layer.msg(res.message || res.msg || '列表加载失败', { icon: 2 });
                return { code: 1, msg: res.message || '', count: 0, data: [] };
            }
            return { code: 0, msg: res.msg || '', count: res.count || 0, data: res.data || [] };
        }
    });

    function reloadTable() {
        tableIns.reload({ where: { keyword: $.trim($('#userKeyword').val() || '') } });
    }

    function openForm(title, url) {
        layer.open({
            type: 2,
            title: title,
            area: ['780px', '92%'],
            shade: [0.5, '#000'],
            shadeClose: 0,
            closeBtn: 1,
            content: url,
            end: function () { reloadTable(); }
        });
    }

    table.on('toolbar(' + TABLE_ID + ')', function (obj) {
        if (obj.event === 'add') {
            openForm('新建点位', '/user/cmspro/maps/markers/create');
        }
    });

    table.on('tool(' + TABLE_ID + ')', function (obj) {
        if (obj.event === 'edit') {
            openForm('编辑点位', '/user/cmspro/maps/markers/' + obj.data.id + '/edit');
        } else if (obj.event === 'del') {
            layer.confirm('确定删除点位「' + obj.data.title + '」？', { icon: 3, title: '操作确认' }, function (index) {
                layer.close(index);
                if (submitting) { return; }
                submitting = true;
                var loadIndex = layer.load(2);
                $.ajax({
                    url: '/user/cmspro/maps/api/markers/' + obj.data.id,
                    type: 'DELETE',
                    success: function (res) {
                        layer.close(loadIndex);
                        submitting = false;
                        layer.msg(res.message || '删除完成', { icon: res.code === 0 ? 1 : 2 });
                        if (res.code === 0) { reloadTable(); }
                    },
                    error: function (xhr) {
                        layer.close(loadIndex);
                        submitting = false;
                        showError(xhr);
                    }
                });
            });
        }
    });

    $('#btnUserSearch').on('click', function () {
        tableIns.reload({ where: { keyword: $.trim($('#userKeyword').val() || '') }, page: { curr: 1 } });
    });
});
</script>
</body>
</html>