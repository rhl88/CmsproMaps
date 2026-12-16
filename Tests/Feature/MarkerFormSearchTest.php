<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Services\MapProvider;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 标注表单：地图信息 / 标注信息 两个 Tab，地点搜索直接调用厂商前端 JS SDK。
 *
 * 覆盖：Tab 划分与字段归属、地图信息 Tab 内「经纬度同行 → 地点搜索 → 地图选点」顺序、
 * 搜索脚本走前端 SDK（不再请求服务端地理编码代理）、编辑页同样生效、
 * 前端组件三家 SDK 检索分支与腾讯 SDK 地址带 service 服务库。
 */
class MarkerFormSearchTest extends CmsproMapsTestCase
{
    /** 表单分为「地图信息」「标注信息」两个 Tab，字段按归属拆分。 */
    public function test_表单分为地图信息与标注信息两个Tab(): void
    {
        $this->actingAdmin();

        $html = $this->get('/admin/cmspro/maps/markers/create')->assertOk()->getContent();

        $this->assertStringContainsString('lay-filter="markerTab"', $html);
        $this->assertStringContainsString('地图信息</li>', $html);
        $this->assertStringContainsString('标注信息</li>', $html);

        $mapTabStart = strpos($html, '<div class="layui-tab-item layui-show">');
        $infoTabStart = strpos($html, '<div class="layui-tab-item">', $mapTabStart === false ? 0 : $mapTabStart);
        $this->assertNotFalse($mapTabStart, '未找到默认激活的地图信息 Tab');
        $this->assertNotFalse($infoTabStart, '未找到标注信息 Tab');

        $mapTab = substr($html, $mapTabStart, $infoTabStart - $mapTabStart);
        $infoTab = substr($html, $infoTabStart);

        // 地图信息 Tab：经度、纬度、地点搜索、地图选点
        $this->assertStringContainsString('name="lng"', $mapTab);
        $this->assertStringContainsString('name="lat"', $mapTab);
        $this->assertStringContainsString('id="mapKeyword"', $mapTab);
        $this->assertStringContainsString('id="marker-picker"', $mapTab);
        // 其它字段不得留在地图信息 Tab
        foreach (['name="title"', 'name="category_id"', 'name="address"', 'name="contact"', 'name="phone"',
                     'name="image"', 'name="summary"', 'name="link_url"', 'name="extra"',
                     'name="icon"', 'name="color"', 'name="status"', 'name="sort"'] as $field) {
            $this->assertStringNotContainsString($field, $mapTab, '地图信息 Tab 不应包含字段：' . $field);
        }

        // 标注信息 Tab：其余全部表单字段
        foreach (['name="title"', 'name="category_id"', 'name="address"', 'name="contact"', 'name="phone"',
                     'name="image"', 'name="summary"', 'name="link_url"', 'name="extra"',
                     'name="icon"', 'name="color"', 'name="status"', 'name="sort"'] as $field) {
            $this->assertStringContainsString($field, $infoTab, '标注信息 Tab 缺少字段：' . $field);
        }
        // 经纬度与选点只在地图信息 Tab
        $this->assertStringNotContainsString('name="lng"', $infoTab);
        $this->assertStringNotContainsString('name="lat"', $infoTab);
        $this->assertStringNotContainsString('id="mapKeyword"', $infoTab);
        $this->assertStringNotContainsString('id="marker-picker"', $infoTab);
    }

    /** 地图信息 Tab 内：经度与纬度同行，下面依次是地点搜索、地图选点。 */
    public function test_经纬度同行且搜索位于地图选点上方(): void
    {
        $this->actingAdmin();

        $html = $this->get('/admin/cmspro/maps/markers/create')->assertOk()->getContent();

        $this->assertSame(1, preg_match('/class="layui-form-item cmspro-maps-inline-row"(.*?)for="mapKeyword"/s', $html, $m), '未找到经度/纬度同行容器');
        $row = $m[1];

        $this->assertStringContainsString('name="lng"', $row);
        $this->assertStringContainsString('name="lat"', $row);
        $this->assertStringNotContainsString('name="category_id"', $row, '分类已移至标注信息 Tab');
        // 同行内采用自定义弹性单元格，不再使用独占一行的 layui-input-block
        $this->assertStringNotContainsString('layui-input-block', $row);

        $keywordPos = strpos($html, 'id="mapKeyword"');
        $buttonPos = strpos($html, 'id="btnMapSearch"');
        $resultsPos = strpos($html, 'id="mapSearchResults"');
        $mapPos = strpos($html, 'id="marker-picker"');

        $this->assertNotFalse($keywordPos, '缺少关键词搜索框');
        $this->assertNotFalse($buttonPos, '缺少搜索按钮');
        $this->assertNotFalse($resultsPos, '缺少搜索结果列表容器');
        $this->assertNotFalse($mapPos, '缺少地图选点容器');
        $this->assertLessThan($mapPos, $keywordPos, '搜索框必须位于地图选点容器之前');
        $this->assertLessThan($mapPos, $buttonPos, '搜索按钮必须位于地图选点容器之前');
        $this->assertLessThan($mapPos, $resultsPos, '搜索结果列表必须位于地图选点容器之前');
        // 先搜索、再选点：经纬度同行在前
        $this->assertLessThan($keywordPos, strpos($html, 'class="layui-form-item cmspro-maps-inline-row"'));

        // 关键词框不设 name，避免随标注表单一起提交
        $this->assertStringNotContainsString('name="mapKeyword"', $html);
        $this->assertMatchesRegularExpression('/<input type="text" id="mapKeyword" class="layui-input"[^>]*>/', $html);
    }

    /** 搜索脚本直接调用前端组件 SDK 检索，不再经过服务端地理编码代理。 */
    public function test_地点搜索走前端SDK不再依赖服务端代理(): void
    {
        $this->actingAdmin();

        $response = $this->get('/admin/cmspro/maps/markers/create')->assertOk();
        $response->assertSee('pickCtx.search(keyword)', false)
            ->assertSee("$('#btnMapSearch').on('click', searchLocation)", false)
            ->assertSee("$('#mapKeyword').on('keydown'", false)
            ->assertSee('chooseSearchResult', false)
            ->assertSee('renderSearchResults(list)', false)
            ->assertSee('locateOnMap(lng, lat)', false)
            ->assertSee('pickCtx.locate(lng, lat)', false)
            ->assertSee("$('#lng').val(lng.toFixed(6))", false)
            ->assertSee("$('#lat').val(lat.toFixed(6))", false)
            ->assertSee('element.tabChange(\'markerTab\', 0)', false);

        $html = $response->getContent();
        // 不再发起服务端地理编码请求（渲染配置中的 geocodeUrl 字段保留，不再被表单脚本使用）
        $this->assertStringNotContainsString('url: mapConfig.geocodeUrl', $html);
        $this->assertStringNotContainsString('data: { address: keyword }', $html);
        $this->assertStringNotContainsString('服务端地图接口未启用', $html);
    }

    /** 编辑页同样带 Tab 布局与地点搜索框。 */
    public function test_编辑页同样带Tab布局与搜索框(): void
    {
        $this->actingAdmin();
        $marker = \App\Apps\CmsproMaps\Models\MapMarker::create([
            'title'  => '测试点位',
            'lng'    => 116.397428,
            'lat'    => 39.90923,
            'status' => 1,
            'sort'   => 0,
        ]);

        $this->get('/admin/cmspro/maps/markers/' . $marker->id . '/edit')
            ->assertOk()
            ->assertSee('lay-filter="markerTab"', false)
            ->assertSee('地图信息</li>', false)
            ->assertSee('标注信息</li>', false)
            ->assertSee('cmspro-maps-inline-row', false)
            ->assertSee('id="mapKeyword"', false)
            ->assertSee('id="marker-picker"', false);
    }

    /** 前端组件 pick 上下文提供 locate 定位与 search 检索能力，三家 SDK 均有分支。 */
    public function test_前端组件提供定位与检索能力(): void
    {
        $js = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/js/cmspro-maps.js'));

        $this->assertStringContainsString("var VERSION = '1.0.15';", $js);
        $this->assertStringContainsString('function fromInternal(', $js);
        $this->assertStringContainsString('ctx.locate = function (lng, lat)', $js);
        $this->assertStringContainsString('ctx.map.setCenter(new api.LatLng(p.lat, p.lng))', $js, '腾讯定位平移');
        $this->assertStringContainsString('ctx.map.setCenter([p.lng, p.lat])', $js, '高德定位平移');
        $this->assertStringContainsString('ctx.map.panTo(new api.Point(p.lng, p.lat))', $js, '百度定位平移');
        $this->assertStringContainsString('+ 0.0065', $js, 'GCJ-02 → BD-09 经度偏移');
        $this->assertStringContainsString('+ 0.006', $js, 'GCJ-02 → BD-09 纬度偏移');

        // 前端 SDK 地点检索：三家各自的服务能力
        $this->assertStringContainsString('ctx.search = function (keyword)', $js);
        $this->assertStringContainsString('api.service.Suggestion', $js, '腾讯检索走 TMap.service.Suggestion');
        $this->assertStringContainsString('suggestion.getSuggestions(params)', $js);
        // 腾讯 Key 开启 WebServiceAPI 签名校验时通过 servicesk 携带 SK
        $this->assertStringContainsString('function searchTencent(api, keyword, serviceSk)', $js);
        $this->assertStringContainsString('if (serviceSk) { params.servicesk = serviceSk; }', $js);
        $this->assertStringContainsString('searchTencent(api, text, config.serviceSk)', $js);
        $this->assertStringContainsString("serviceSk: config.serviceSk || ''", $js);
        // 腾讯/高德检索错误映射为可操作中文提示
        $this->assertStringContainsString('function tencentSearchError(res, fallback)', $js);
        $this->assertStringContainsString('腾讯地图检索失败：当前 Key 开启了 WebServiceAPI 签名校验', $js);
        $this->assertStringContainsString('function amapSearchError(result)', $js);
        $this->assertStringContainsString("info === 'USERKEY_PLAT_NOMATCH' || infocode === '10009'", $js);
        $this->assertStringContainsString('高德地图 Key 与平台不匹配（10009）', $js);
        $this->assertStringContainsString("api.plugin('AMap.PlaceSearch'", $js, '高德按需加载 PlaceSearch 插件');
        $this->assertStringContainsString('placeSearch.search(keyword, function (status, result)', $js);
        $this->assertStringContainsString("new api.LocalSearch('全国', options)", $js, '百度本地检索优先全国范围');
        $this->assertStringContainsString('searcher.search(keyword)', $js);
        $this->assertStringContainsString('toInternal(item.lng, item.lat, provider)', $js, '百度 BD-09 结果转内部 GCJ-02');

        // 百度 GL 部分版本 LocalSearch 返回 BD09MC 米制坐标，必须先还原为 BD-09 经纬度
        $this->assertStringContainsString('var BD09MC_TO_BD09 = [', $js);
        $this->assertStringContainsString('function bd09McToBd09(lng, lat)', $js);
        $this->assertStringContainsString('function isDegreeLatLng(lng, lat)', $js);
        $this->assertStringContainsString('if (!isDegreeLatLng(rawLng, rawLat))', $js, '检索结果坐标越界时按 BD09MC 还原');
        $this->assertStringContainsString('if (!isDegreeLatLng(clickLng, clickLat))', $js, '地图点击坐标越界时兜底还原');
        $this->assertStringContainsString('CmsproMaps', $js);
    }

    /** 提交前兜底校验经纬度范围，避免墨卡托米制坐标等非法值提交到后端才报错。 */
    public function test_提交前校验经纬度范围(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('var checkLng = Number(trimText($(\'#lng\').val()));', false)
            ->assertSee('var checkLat = Number(trimText($(\'#lat\').val()));', false)
            ->assertSee('Math.abs(checkLng) > 180 || Math.abs(checkLat) > 90', false)
            ->assertSee('经纬度超出有效范围，请在地图上重新选点或搜索定位', false);
    }

    /** 腾讯 SDK 地址加载 service 服务库，保障 TMap.service 检索可用。 */
    public function test_腾讯SDK地址加载service服务库(): void
    {
        $url = MapProvider::sdkUrl(MapProvider::TENCENT, 'UNIT-TEST-KEY');
        $this->assertStringContainsString('libraries=service', $url);
        $this->assertStringContainsString('key=UNIT-TEST-KEY', $url);
    }

    /** 腾讯 SK 可在设置页配置，并在腾讯默认厂商下随渲染配置下发前端；其他厂商不下发。 */
    public function test_设置页可配置腾讯SK并下发前端配置(): void
    {
        $this->actingAdmin();
        app(\App\Apps\CmsproMaps\Services\SettingService::class)->set([
            'provider'       => 'tencent',
            'tencent_js_key' => 'TENCENT-JS-KEY',
            'tencent_js_sk'  => 'TENCENT-JS-SK',
        ]);

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('name="tencent_js_sk"', false)
            ->assertSee('value="TENCENT-JS-SK"', false)
            ->assertSee('腾讯 JS SK', false);

        $mapService = app(\App\Apps\CmsproMaps\Services\MapService::class);
        $this->assertSame('TENCENT-JS-SK', $mapService->renderConfig()['serviceSk']);

        app(\App\Apps\CmsproMaps\Services\SettingService::class)->set(['provider' => 'amap']);
        $this->assertSame('', $mapService->renderConfig()['serviceSk'], '非腾讯厂商不下发 serviceSk');
    }

    /** 标注表单 Tab 容器不裁剪下拉列表：overflow 为 visible，顶部圆角由标题栏自身补齐。 */
    public function test_表单Tab容器不裁剪下拉列表(): void
    {
        $this->actingAdmin();

        $html = $this->get('/admin/cmspro/maps/markers/create')->assertOk()->getContent();

        $this->assertStringContainsString('.cmspro-maps-tab { background: #fff; border: 1px solid var(--cmspro-maps-border); border-radius: var(--cmspro-maps-radius); overflow: visible; }', $html);
        $this->assertStringContainsString('.cmspro-maps-tab > .layui-tab-title { padding-left: 5px; background: var(--cmspro-maps-bg); border-radius: var(--cmspro-maps-radius) var(--cmspro-maps-radius) 0 0; }', $html);
    }
}