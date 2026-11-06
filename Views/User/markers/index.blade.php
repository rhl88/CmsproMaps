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
</head>
<body>
<div class="pear-container">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-header"><i class="fa fa-info-circle" aria-hidden="true"></i> 说明</div>
                <div class="layui-card-body">这里仅展示归属于当前登录账号的点位。</div>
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
    var layer = layui.layer;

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

    layui.table.render({
        elem: '#user-marker-table',
        url: '/user/cmspro/maps/api/markers',
        skin: false,
        request: { pageName: 'page', limitName: 'per_page' },
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30, 50, 100] },
        cols: [[
            { field: 'id', title: 'ID', width: 80 },
            { field: 'title', title: '标注名称', minWidth: 160 },
            { field: 'category', title: '分类', width: 110 },
            { field: 'address', title: '地址', minWidth: 180 },
            { field: 'status', title: '状态', width: 90, templet: '#userStatusTpl' },
            { field: 'create_time', title: '创建时间', width: 170 }
        ]],
        parseData: function (res) {
            if (res.code !== 0) {
                layer.msg(res.message || res.msg || '列表加载失败', { icon: 2 });
                return { code: 1, msg: res.message || '', count: 0, data: [] };
            }
            return { code: 0, msg: res.msg || '', count: res.count || 0, data: res.data || [] };
        }
    });
});
</script>
</body>
</html>
