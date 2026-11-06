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
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; margin: 0; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .layui-form-label { white-space: nowrap; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<form class="layui-form" lay-filter="markerForm">
    <input type="hidden" id="id" name="id" value="{{ $id }}">
    <div class="layui-row">
        <div class="layui-form-item">
            <label class="layui-form-label">标注名称 <span style="color:red;">*</span></label>
            <div class="layui-input-block"><input type="text" name="title" required class="layui-input" maxlength="120" placeholder="如：公司总部"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">分类</label>
            <div class="layui-input-block"><input type="text" name="category" class="layui-input" maxlength="50" placeholder="如：门店 / 网点"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">经度 <span style="color:red;">*</span></label>
            <div class="layui-input-block"><input type="text" name="lng" id="lng" required class="layui-input" placeholder="GCJ-02 经度，如 116.397428"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">纬度 <span style="color:red;">*</span></label>
            <div class="layui-input-block"><input type="text" name="lat" id="lat" required class="layui-input" placeholder="GCJ-02 纬度，如 39.90923"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">地图选点</label>
            <div class="layui-input-block">
                <div class="cmspro-maps-picker-hint">在地图上单击即可回填经纬度（自动转换为内部 GCJ-02 坐标）</div>
                <div id="marker-picker" class="cmspro-maps-container cmspro-maps-picker"></div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">详细地址</label>
            <div class="layui-input-block"><input type="text" name="address" class="layui-input" maxlength="255"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">联系人</label>
            <div class="layui-input-block"><input type="text" name="contact" class="layui-input" maxlength="50"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">联系电话</label>
            <div class="layui-input-block"><input type="text" name="phone" class="layui-input" maxlength="30"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">信息窗图片</label>
            <div class="layui-input-block"><input type="text" name="image" class="layui-input" maxlength="255" placeholder="http(s) 图片地址"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">信息窗简介</label>
            <div class="layui-input-block"><textarea name="summary" class="layui-textarea" maxlength="500"></textarea></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">跳转链接</label>
            <div class="layui-input-block"><input type="text" name="link_url" class="layui-input" maxlength="255" placeholder="须以 http:// 或 https:// 开头"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">附加文本</label>
            <div class="layui-input-block"><input type="text" name="extra" class="layui-input" maxlength="1000"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">图标 / 颜色</label>
            <div class="layui-input-inline" style="width:120px;"><input type="text" name="icon" class="layui-input" value="default"></div>
            <div class="layui-input-inline" style="width:120px;"><input type="text" name="color" class="layui-input" value="#2d7ff9"></div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">状态</label>
            <div class="layui-input-block">
                <select name="status">
                    <option value="1">启用</option>
                    <option value="0">禁用</option>
                </select>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">排序</label>
            <div class="layui-input-block"><input type="number" name="sort" class="layui-input" value="0"></div>
        </div>
    </div>
    <div class="bottom">
        <div class="button-container">
            <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">提交</button>
            <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCancel">取消</button>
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

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () { top.location.href = '/admin/login'; }
        }
    });

    if (id && id !== '0') {
        $.get('/admin/cmspro/maps/api/markers/' + id, function (res) {
            if (res.code === 0) {
                form.val('markerForm', res.data);
                form.render();
            }
        });
    }

    var mapConfig = @json($mapConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    CmsproMaps.pick(document.getElementById('marker-picker'), mapConfig, function (lng, lat) {
        $('#lng').val(lng.toFixed(6));
        $('#lat').val(lat.toFixed(6));
        layer.msg('已选取坐标', { icon: 1, time: 800 });
    });

    form.on('submit(save)', function (data) {
        var payload = data.field;
        var isEdit = id && id !== '0';
        $.ajax({
            url: isEdit ? '/admin/cmspro/maps/api/markers/' + id : '/admin/cmspro/maps/api/markers',
            type: isEdit ? 'PUT' : 'POST',
            data: payload,
            success: function (res) {
                if (res.code === 0) {
                    layer.msg(res.message || '保存成功', { icon: 1, time: 1000 }, function () {
                        var index = parent.layer.getFrameIndex(window.name);
                        parent.layer.close(index);
                    });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2 });
                }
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
