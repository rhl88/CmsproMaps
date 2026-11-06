<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>地图预览</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.maps/css/cmspro-maps.css') }}">
    <style>
        html, body { height: 100%; margin: 0; padding: 0; }
        #cmspro-maps-preview { height: calc(100vh - 24px); margin: 12px; }
    </style>
</head>
<body>
    <div id="cmspro-maps-preview" class="cmspro-maps-container" role="region" aria-label="地图预览容器"></div>
    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script src="{{ asset('apps/cmspro.maps/js/cmspro-maps.js') }}"></script>
    <script>
    (function () {
        var config = @json($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        CmsproMaps.init(document.getElementById('cmspro-maps-preview'), config);
    })();
    </script>
</body>
</html>
