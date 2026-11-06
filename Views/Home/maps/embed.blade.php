<!DOCTYPE html>
<html lang="zh-CN" class="cmspro-maps-embed">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>嵌入地图</title>
    <link rel="stylesheet" href="{{ asset('apps/cmspro.maps/css/cmspro-maps.css') }}">
</head>
<body>
    <div id="cmspro-maps-embed-container" class="cmspro-maps-container" style="height: 100vh;" role="region" aria-label="嵌入地图容器"></div>
    @if (! $config['configured'])
        <div class="cmspro-maps-notice" role="status">未配置地图密钥，请在「地图 → 应用设置」中填写所选厂商的密钥。</div>
    @endif
    <script src="{{ asset('apps/cmspro.maps/js/cmspro-maps.js') }}"></script>
    <script>
    (function () {
        var config = @json($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        CmsproMaps.init(document.getElementById('cmspro-maps-embed-container'), config);
    })();
    </script>
</body>
</html>
