@extends('cmspro.maps::Home.layouts.map')

@section('title', $title ?? '地图展示')

@section('content')
    <div id="cmspro-maps-home" class="cmspro-maps-container" style="height: {{ $config['height'] }};" role="region" aria-label="地图展示容器"></div>
    @if (! $config['configured'])
        <div class="cmspro-maps-notice" role="status">未配置地图密钥，请在「地图 → 应用设置」中填写所选厂商的密钥。</div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    var config = @json($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    CmsproMaps.init(document.getElementById('cmspro-maps-home'), config);
})();
</script>
@endpush
