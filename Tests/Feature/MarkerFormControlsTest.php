<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 标注表单「图标 / 颜色」控件改造与布局修复回归测试。
 *
 * 覆盖：文本输入改为下拉、预设选项、色块预览、历史自定义值兼容、
 * 表单行拆分与留白、前端组件按图标与颜色渲染。
 */
class MarkerFormControlsTest extends CmsproMapsTestCase
{
    /** 图标与颜色不再要求手填文本，改为下拉选择。 */
    public function test_图标与颜色改为下拉选择(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('<select name="icon" id="icon"', false)
            ->assertSee('<select name="color" id="color"', false)
            ->assertDontSee('type="text" name="icon"', false)
            ->assertDontSee('type="text" name="color"', false);
    }

    /** 两个字段拆成独立表单行，长标签不再与控件贴边。 */
    public function test_图标与颜色拆为独立表单行(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('for="icon">标注图标', false)
            ->assertSee('for="color">标注颜色', false)
            ->assertDontSee('图标 / 颜色', false)
            ->assertDontSee('layui-input-inline', false);
    }

    /** 图标提供可选形状，颜色提供语义色板。 */
    public function test_图标与颜色提供预设选项(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('value="default" selected', false)
            ->assertSee('>水滴（默认）</option>', false)
            ->assertSee('value="circle"', false)
            ->assertSee('value="square"', false)
            ->assertSee('value="diamond"', false)
            ->assertSee('value="star"', false)
            ->assertSee('value="#1e9fff" selected', false)
            ->assertSee('value="#16b777"', false)
            ->assertSee('value="#ff5722"', false)
            ->assertSee('value="#ffb800"', false);
    }

    /** 颜色下拉旁展示实时色块与色值，选择后立即反馈。 */
    public function test_颜色选择带色块预览与联动(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('id="colorPreview"', false)
            ->assertSee('id="colorValue"', false)
            ->assertSee('syncColorPreview()', false)
            ->assertSee("form.on('select(colorSelect)'", false)
            ->assertSee('aria-label="标注颜色"', false);
    }

    /** 表单统一 label 宽度、控件留白与清除浮动，避免文字被遮挡。 */
    public function test_表单布局修复标签与控件重叠(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('class="layui-form cmspro-maps-form"', false)
            ->assertSee('.cmspro-maps-form .layui-form-label { width: 110px;', false)
            ->assertSee('.cmspro-maps-form .layui-input-block { margin-left: 120px;', false)
            ->assertSee('clear: both', false);
    }

    /** 历史任意颜色 / 图标值编辑时保留为选项，避免保存被静默改写。 */
    public function test_编辑时历史自定义值保留为选项(): void
    {
        $this->actingAdmin();
        $marker = MapMarker::create($this->markerData([
            'icon'  => 'legacy_pin',
            'color' => '#abcdef',
        ]));

        $this->get('/admin/cmspro/maps/markers/' . $marker->id . '/edit')
            ->assertOk()
            ->assertSee('<option value="legacy_pin" selected>自定义图标（legacy_pin）</option>', false)
            ->assertSee('<option value="#abcdef" selected>自定义颜色（#abcdef）</option>', false);
    }

    /** 编辑预设值时选中对应选项。 */
    public function test_编辑时预设值正常选中(): void
    {
        $this->actingAdmin();
        $marker = MapMarker::create($this->markerData([
            'icon'  => 'star',
            'color' => '#16b777',
        ]));

        $this->get('/admin/cmspro/maps/markers/' . $marker->id . '/edit')
            ->assertOk()
            ->assertSee('<option value="star" selected>星形</option>', false)
            ->assertSee('<option value="#16b777" selected>绿色</option>', false);
    }

    /** 前端组件按图标形状与颜色生成标记，选择真正生效。 */
    public function test_前端组件按图标与颜色生成标记(): void
    {
        $js = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/js/cmspro-maps.js'));

        $this->assertStringContainsString('var ICON_SHAPES', $js);
        $this->assertStringContainsString('function markerSvg(', $js);
        $this->assertStringContainsString('/^#[0-9a-fA-F]{6}$/', $js, '颜色必须白名单校验，避免任意文本注入 SVG');
        $this->assertStringContainsString('src: markerSvg(m)', $js, '腾讯地图需按点位使用独立图标');
        $this->assertStringContainsString('image: markerSvg(m)', $js, '高德地图需按点位使用独立图标');
        $this->assertStringContainsString('new api.Icon(markerSvg(m)', $js, '百度地图需按点位使用独立图标');
    }

    /** 直接构造一条合法标注数据。 */
    private function markerData(array $override = []): array
    {
        return array_merge([
            'title'  => '测试点位',
            'lng'    => 116.397428,
            'lat'    => 39.90923,
            'status' => 1,
            'sort'   => 0,
        ], $override);
    }
}
