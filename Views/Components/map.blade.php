{{--
    可复用地图片段：其他应用可直接 @include('cmspro.maps::Components.map', ['options' => [...]])，
    或调用辅助函数 cmspro_maps_render($options)。options 支持 height / provider / ids / category / lng / lat / zoom / markers。
--}}
@php
    $options = $options ?? [];
    $mapConfig = app(\App\Apps\CmsproMaps\Services\MapService::class)->renderConfig($options);
    $containerId = 'cmspro-maps-' . \Illuminate\Support\Str::random(8);
@endphp
<div id="{{ $containerId }}" class="cmspro-maps-container" style="height: {{ $mapConfig['height'] }};"></div>
<script src="{{ asset('apps/cmspro.maps/js/cmspro-maps.js') }}"></script>
<script>
(function () {
    var config = @json($mapConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    CmsproMaps.init(document.getElementById(@json($containerId)), config);
})();
</script>
