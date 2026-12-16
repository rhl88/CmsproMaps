<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 标注表单：分类 / 经度 / 纬度 同行显示，地图选点上方新增关键词搜索框。
 *
 * 覆盖：三字段同处一个表单行、搜索框位于地图容器之前且不随表单提交、
 * 搜索走服务端地理编码代理、前端组件 pick 上下文提供 locate 定位能力。
 */
class MarkerFormSearchTest extends CmsproMapsTestCase
{
    /** 分类、经度、纬度三个字段在同一个表单行内（不是三行）。 */
    public function test_分类经纬度同行显示(): void
    {
        $this->actingAdmin();

        $html = $this->get('/admin/cmspro/maps/markers/create')->assertOk()->getContent();

        $this->assertSame(1, preg_match('/class="layui-form-item cmspro-maps-inline-row"(.*?)for="mapKeyword"/s', $html, $m), '未找到分类/经度/纬度同行容器');
        $row = $m[1];

        $this->assertStringContainsString('name="category_id"', $row);
        $this->assertStringContainsString('name="lng"', $row);
        $this->assertStringContainsString('name="lat"', $row);
        // 同行内采用自定义弹性单元格，不再使用独占一行的 layui-input-block
        $this->assertStringNotContainsString('layui-input-block', $row);
    }

    /** 搜索框与搜索按钮在地图容器之前，且关键词输入框不参与表单提交。 */
    public function test_关键词搜索框位于地图选点上方(): void
    {
        $this->actingAdmin();

        $html = $this->get('/admin/cmspro/maps/markers/create')->assertOk()->getContent();

        $keywordPos = strpos($html, 'id="mapKeyword"');
        $buttonPos = strpos($html, 'id="btnMapSearch"');
        $mapPos = strpos($html, 'id="marker-picker"');

        $this->assertNotFalse($keywordPos, '缺少关键词搜索框');
        $this->assertNotFalse($buttonPos, '缺少搜索按钮');
        $this->assertNotFalse($mapPos, '缺少地图选点容器');
        $this->assertLessThan($mapPos, $keywordPos, '搜索框必须位于地图选点容器之前');
        $this->assertLessThan($mapPos, $buttonPos, '搜索按钮必须位于地图选点容器之前');

        // 关键词框不设 name，避免随标注表单一起提交
        $this->assertStringNotContainsString('name="mapKeyword"', $html);
        $this->assertMatchesRegularExpression('/<input type="text" id="mapKeyword" class="layui-input"[^>]*>/', $html);
    }

    /** 搜索脚本已绑定：点击与回车触发，调用服务端地理编码代理并回填定位。 */
    public function test_搜索脚本调用地理编码并定位地图(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('function searchLocation()', false)
            ->assertSee('mapConfig.geocodeUrl', false)
            ->assertSee("data: { address: keyword }", false)
            ->assertSee("$('#btnMapSearch').on('click', searchLocation)", false)
            ->assertSee("$('#mapKeyword').on('keydown'", false)
            ->assertSee('locateOnMap(lng, lat)', false)
            ->assertSee('pickCtx.locate(lng, lat)', false)
            ->assertSee("$('#lng').val(lng.toFixed(6))", false)
            ->assertSee("$('#lat').val(lat.toFixed(6))", false);
    }

    /** 编辑页同样带搜索框与同行布局。 */
    public function test_编辑页同样带同行布局与搜索框(): void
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
            ->assertSee('cmspro-maps-inline-row', false)
            ->assertSee('id="mapKeyword"', false);
    }

    /** 前端组件 pick 返回的上下文带 locate 方法，三家 SDK 均有定位分支。 */
    public function test_前端组件提供定位能力(): void
    {
        $js = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/js/cmspro-maps.js'));

        $this->assertStringContainsString("var VERSION = '1.0.10';", $js);
        $this->assertStringContainsString('function fromInternal(', $js);
        $this->assertStringContainsString('ctx.locate = function (lng, lat)', $js);
        $this->assertStringContainsString('ctx.map.setCenter(new api.LatLng(p.lat, p.lng))', $js, '腾讯定位平移');
        $this->assertStringContainsString('ctx.map.setCenter([p.lng, p.lat])', $js, '高德定位平移');
        $this->assertStringContainsString('ctx.map.panTo(new api.Point(p.lng, p.lat))', $js, '百度定位平移');
        $this->assertStringContainsString('+ 0.0065', $js, 'GCJ-02 → BD-09 经度偏移');
        $this->assertStringContainsString('+ 0.006', $js, 'GCJ-02 → BD-09 纬度偏移');
        $this->assertStringContainsString('CmsproMaps', $js);
    }
}