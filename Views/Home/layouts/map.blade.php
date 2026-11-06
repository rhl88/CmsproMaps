<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '地图')</title>
    <link rel="stylesheet" href="{{ asset('apps/cmspro.maps/css/cmspro-maps.css') }}">
</head>
<body class="cmspro-maps-page">
    <header class="cmspro-maps-header" aria-label="页面标题">
        <h1>@yield('title', '地图')</h1>
        <p>位置与标注展示 · 支持腾讯、高德、百度三家合规地图</p>
    </header>
    <main class="cmspro-maps-body" aria-label="地图展示区">
        @yield('content')
    </main>
    <footer class="cmspro-maps-footer" aria-label="页脚">地图应用 · CmsPro v5</footer>
    <div id="cmspro-maps-toast" class="cmspro-maps-toast" role="status" aria-live="polite" aria-atomic="true"></div>
    <script src="{{ asset('apps/cmspro.maps/js/cmspro-maps.js') }}"></script>
    @stack('scripts')
</body>
</html>
