@extends('cmspro.maps::Home.layouts.map')

@section('title', $title ?? '地图展示')

@section('content')
    @if (($isSingle ?? false) && $marker === null)
        <div class="cmspro-maps-notice" role="status">该标注不存在或已停用，请返回列表选择其他标注。</div>
    @else
        @if ($isSingle ?? false)
            <section class="cmspro-maps-detail" aria-label="标注详情">
                <h2 class="cmspro-maps-detail-title">{{ $marker['title'] }}</h2>
                @if (preg_match('#^(https?://|/(?!/))#i', (string) ($marker['image'] ?? '')))
                    <img class="cmspro-maps-info-image cmspro-maps-detail-image" src="{{ $marker['image'] }}" alt="{{ $marker['title'] }}">
                @endif
                <dl class="cmspro-maps-detail-list">
                    @foreach (['address' => '地址', 'contact' => '联系人', 'phone' => '电话', 'summary' => '简介'] as $field => $label)
                        @if (trim((string) ($marker[$field] ?? '')) !== '')
                            <div class="cmspro-maps-detail-row">
                                <dt>{{ $label }}</dt>
                                <dd class="cmspro-maps-detail-value">{{ $marker[$field] }}</dd>
                            </div>
                        @endif
                    @endforeach
                    @if (trim((string) ($marker['extra'] ?? '')) !== '')
                        <div class="cmspro-maps-detail-row">
                            <dd class="cmspro-maps-detail-value">{{ $marker['extra'] }}</dd>
                        </div>
                    @endif
                </dl>
                @if (preg_match('#^https?://#i', (string) ($marker['link_url'] ?? '')))
                    <a class="cmspro-maps-info-link" href="{{ $marker['link_url'] }}" target="_blank" rel="noopener noreferrer">查看详情</a>
                @endif
            </section>
        @endif
        <div id="cmspro-maps-home" class="cmspro-maps-container" style="height: {{ $config['height'] }};" role="region" aria-label="地图展示容器"></div>
        @if (! $config['configured'])
            <div class="cmspro-maps-notice" role="status">未配置地图密钥，请在「地图 → 应用设置」中填写所选厂商的密钥。</div>
        @endif
    @endif
@endsection

@push('scripts')
@if (! ($isSingle ?? false) || $marker !== null)
<script>
(function () {
    var config = @json($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    CmsproMaps.init(document.getElementById('cmspro-maps-home'), config);
})();
</script>
@endif
@endpush
