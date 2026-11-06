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
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm" style="margin-bottom:10px;">
                <div class="layui-inline">
                    <input type="text" name="keyword" placeholder="标注名称" class="layui-input" style="width:180px;">
                </div>
                <div class="layui-inline">
                    <input type="text" name="category" placeholder="分类" class="layui-input" style="width:140px;">
                </div>
                <button type="button" class="layui-btn layui-btn-sm" id="btnSearch">搜索</button>
            </form>
            <table id="marker-table" lay-filter="marker-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add" data-permission="cmspro.maps.marker.create">新增标注</button>
    <button class="layui-btn layui-btn-sm layui-btn-danger" lay-event="batchDelete" data-permission="cmspro.maps.marker.delete">批量删除</button>
    <button class="layui-btn layui-btn-sm layui-btn-primary" lay-event="preview">地图预览</button>
</script>

<script type="text/html" id="rowBar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit" data-permission="cmspro.maps.marker.update">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del" data-permission="cmspro.maps.marker.delete">删除</a>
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
    var layer = layui.layer;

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

    var tableIns = table.render({
        elem: '#marker-table',
        url: '/admin/cmspro/maps/api/markers',
        toolbar: '#toolbar',
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30, 50, 100] },
        cols: [[
            { type: 'checkbox' },
            { field: 'id', title: 'ID', width: 80, sort: true },
            { field: 'title', title: '标注名称', minWidth: 140 },
            { field: 'category', title: '分类', width: 110 },
            { field: 'lng', title: '经度', width: 120 },
            { field: 'lat', title: '纬度', width: 120 },
            { field: 'address', title: '地址', minWidth: 160 },
            { field: 'status', title: '状态', width: 90, templet: '#statusTpl' },
            { field: 'create_time', title: '创建时间', width: 170 },
            { title: '操作', width: 130, fixed: 'right', templet: '#rowBar' }
        ]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || '', count: res.count || 0, data: res.data || [] };
        }
    });

    function hidePermButtons() {
        $('[data-permission]').each(function () {
            if (!window.hasPermission || !window.hasPermission($(this).data('permission'))) {
                $(this).hide();
            }
        });
    }
    hidePermButtons();

    $('#btnSearch').on('click', function () {
        var form = layui.form.val('searchForm');
        tableIns.reload({ where: { keyword: form.keyword || '', category: form.category || '' }, page: { curr: 1 } });
    });

    table.on('toolbar(marker-table)', function (obj) {
        if (obj.event === 'add') {
            layer.open({
                type: 2, title: '新增标注', area: ['780px', '92%'],
                content: '/admin/cmspro/maps/markers/create',
                end: function () { tableIns.reload(); }
            });
        } else if (obj.event === 'preview') {
            window.open('/admin/cmspro/maps/markers/preview');
        } else if (obj.event === 'batchDelete') {
            var checked = table.checkStatus('marker-table').data;
            if (!checked.length) { layer.msg('请先选择标注', { icon: 0 }); return; }
            layer.confirm('确定删除选中的 ' + checked.length + ' 条标注？', function (index) {
                $.post('/admin/cmspro/maps/api/markers/batch-delete', {
                    ids: checked.map(function (row) { return row.id; })
                }, function (res) {
                    layer.msg(res.message || '删除完成', { icon: res.code === 0 ? 1 : 2 });
                    if (res.code === 0) { tableIns.reload(); }
                });
                layer.close(index);
            });
        }
    });

    table.on('tool(marker-table)', function (obj) {
        if (obj.event === 'edit') {
            layer.open({
                type: 2, title: '编辑标注', area: ['780px', '92%'],
                content: '/admin/cmspro/maps/markers/' + obj.data.id + '/edit',
                end: function () { tableIns.reload(); }
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除标注「' + obj.data.title + '」？', function (index) {
                $.ajax({
                    url: '/admin/cmspro/maps/api/markers/' + obj.data.id,
                    type: 'DELETE',
                    success: function (res) {
                        layer.msg(res.message || '删除完成', { icon: res.code === 0 ? 1 : 2 });
                        if (res.code === 0) { tableIns.reload(); }
                    }
                });
                layer.close(index);
            });
        }
    });
});
</script>
</body>
</html>
