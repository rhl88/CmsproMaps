<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>分类管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.maps/css/cmspro-maps.css') }}">
    <style>
        .cmspro-maps-category-tip { color: var(--cmspro-maps-text); font-size: 12px; margin-bottom: 12px; }
        .cmspro-maps-category-form { padding: 20px 20px 0; }
        .cmspro-maps-category-form .layui-form-label { white-space: nowrap; }
        .cmspro-maps-required { color: var(--cmspro-maps-danger); }
        #btnAdd:focus-visible { outline: 2px solid var(--cmspro-maps-info); outline-offset: 2px; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-header"><i class="fa fa-tags" aria-hidden="true"></i> 分类列表</div>
                <div class="layui-card-body">
                    <div class="cmspro-maps-category-tip">改名会自动同步已关联标注的分类名称；仍被标注引用的分类不可删除，请先调整标注分类。</div>
                    <form class="layui-form" lay-filter="searchForm">
                        <div class="layui-inline">
                            <input type="text" name="keyword" aria-label="分类名称" placeholder="请输入分类名称" class="layui-input" style="width:180px;">
                        </div>
                        <button type="button" class="layui-btn layui-btn-sm" id="btnSearch"><i class="fa fa-search" aria-hidden="true"></i> 搜索</button>
                        <div class="layui-inline" style="float:right;">
                            <button type="button" class="layui-btn layui-btn-sm" id="btnAdd" data-permission="cmspro.maps.marker.create">
                                <i class="fa fa-plus" aria-hidden="true"></i> 新增分类
                            </button>
                        </div>
                    </form>
                    <table id="category-table" lay-filter="category-table"></table>
                </div>
            </div>
        </div>
    </div>
</div>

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

<script type="text/html" id="categoryFormTpl">
    <form class="layui-form cmspro-maps-category-form" lay-filter="categoryForm">
        <input type="hidden" name="id" value="0">
        <div class="layui-form-item">
            <label class="layui-form-label" for="categoryName">分类名称 <span class="cmspro-maps-required" aria-hidden="true">*</span></label>
            <div class="layui-input-block">
                <input type="text" name="name" id="categoryName" lay-verify="required" maxlength="50" autocomplete="off" class="layui-input" placeholder="请输入分类名称">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="categorySort">排序</label>
            <div class="layui-input-block"><input type="number" name="sort" id="categorySort" value="0" class="layui-input"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label" for="categoryStatus">状态</label>
            <div class="layui-input-block">
                <select name="status" id="categoryStatus">
                    <option value="1">启用</option>
                    <option value="0">禁用</option>
                </select>
            </div>
        </div>
        <div class="layui-form-item">
            <div class="layui-input-block">
                <button type="submit" class="layui-btn layui-btn-sm" lay-submit lay-filter="categorySave"><i class="fa fa-check" aria-hidden="true"></i> 保存</button>
                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCategoryCancel"><i class="fa fa-times" aria-hidden="true"></i> 取消</button>
            </div>
        </div>
    </form>
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var $ = layui.jquery;
    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;
    var TABLE_ID = 'category-table';
    var submitting = false;
    var currentFormIndex = null;

    /** 分类名拼进确认框 / HTML 前统一转义，避免 XSS。 */
    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /** 解析后端返回的 message；401 已由 statusCode 处理。 */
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

    /** 操作前置权限校验；后端仍有中间件与控制器权限兜底。 */
    function allow(code) {
        if (!window.hasPermission || !window.hasPermission(code)) {
            layer.msg('无操作权限', { icon: 2, time: 1000 });
            return false;
        }
        return true;
    }

    var tableIns = table.render({
        elem: '#' + TABLE_ID,
        url: '/admin/cmspro/maps/api/categories',
        skin: false,
        request: { pageName: 'page', limitName: 'per_page' },
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [15, 30, 50, 100] },
        cols: [[
            { field: 'id', title: 'ID', width: 80, sort: true },
            { field: 'name', title: '分类名称', minWidth: 160 },
            { field: 'sort', title: '排序', width: 90 },
            { field: 'status', title: '状态', width: 90, templet: '#statusTpl' },
            { field: 'marker_count', title: '关联标注', width: 100 },
            { field: 'create_time', title: '创建时间', width: 170 },
            { title: '操作', width: 150, fixed: 'right', templet: '#rowBar' }
        ]],
        parseData: function (res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.msg || '', count: res.count || 0, data: res.data || [] };
        },
        done: function () { hidePermButtons(); }
    });

    /** 新增 / 编辑共用一份表单模板，避免 iframe 内再嵌 iframe。 */
    function openCategoryForm(row) {
        currentFormIndex = layer.open({
            type: 1,
            title: row ? '编辑分类' : '新增分类',
            area: ['480px', '340px'],
            shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1,
            content: $('#categoryFormTpl').html(),
            success: function (layero) {
                form.render();
                if (row) {
                    $(layero).find('input[name="id"]').val(row.id);
                    form.val('categoryForm', {
                        name: row.name,
                        sort: row.sort,
                        status: row.status
                    });
                    form.render('select');
                }
            }
        });
    }

    /** 删除请求统一处理 loading、防重复点击与错误提示。 */
    function requestDelete(row) {
        if (submitting) { return; }
        submitting = true;
        var loadIndex = layer.load(2);
        $.ajax({
            url: '/admin/cmspro/maps/api/categories/' + row.id,
            type: 'DELETE',
            success: function (res) {
                layer.close(loadIndex);
                submitting = false;
                layer.msg(res.message || '删除完成', { icon: res.code === 0 ? 1 : 2 });
                if (res.code === 0) { table.reload(TABLE_ID); }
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
        tableIns.reload({ where: { keyword: filters.keyword || '' }, page: { curr: 1 } });
    });

    $('#btnAdd').on('click', function () {
        if (!allow('cmspro.maps.marker.create')) { return; }
        openCategoryForm(null);
    });

    $(document).on('click', '#btnCategoryCancel', function () {
        if (currentFormIndex !== null) { layer.close(currentFormIndex); }
    });

    /** 保存：新增用 POST，编辑用 PUT，统一处理校验失败文案。 */
    form.on('submit(categorySave)', function (data) {
        if (submitting) { return false; }
        var id = parseInt(data.field.id, 10) || 0;
        var isEdit = id > 0;
        var payload = { name: data.field.name, sort: data.field.sort, status: data.field.status };
        submitting = true;
        var loadIndex = layer.load(2);
        $.ajax({
            url: isEdit ? '/admin/cmspro/maps/api/categories/' + id : '/admin/cmspro/maps/api/categories',
            type: isEdit ? 'PUT' : 'POST',
            data: payload,
            success: function (res) {
                layer.close(loadIndex);
                submitting = false;
                if (res.code === 0) {
                    layer.msg(res.message || '保存成功', { icon: 1, time: 800 }, function () {
                        layer.close(currentFormIndex);
                        table.reload(TABLE_ID);
                    });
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

    table.on('tool(' + TABLE_ID + ')', function (obj) {
        if (obj.event === 'edit') {
            if (!allow('cmspro.maps.marker.update')) { return; }
            openCategoryForm(obj.data);
        } else if (obj.event === 'del') {
            if (!allow('cmspro.maps.marker.delete')) { return; }
            layer.confirm('确定删除分类「' + escapeHtml(obj.data.name) + '」？', { icon: 3, title: '操作确认' }, function (index) {
                layer.close(index);
                requestDelete(obj.data);
            });
        }
    });

    hidePermButtons();
});
</script>
</body>
</html>
