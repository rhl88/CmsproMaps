<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Services\MapService;
use App\Apps\CmsproMaps\Services\MarkerService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use App\Services\HookManager;

/**
 * 扩展能力功能测试：其他应用通过钩子、辅助函数、Blade 片段、URL 复用地图能力。
 */
class ExtensionTest extends CmsproMapsTestCase
{
    public function test_其他应用通过Filter钩子注入标注(): void
    {
        /** @var HookManager $hooks */
        $hooks = app(HookManager::class);
        $hooks->registerFilter('cmspro.maps.markers', function (array $markers) {
            $markers[] = [
                'id' => 'external-1', 'title' => '外部应用点位',
                'lng' => 116.397428, 'lat' => 39.90923, 'status' => 1,
            ];
            return $markers;
        }, 10, 'unit.extension');

        $markers = app(MapService::class)->markers();

        $this->assertContains('外部应用点位', array_column($markers, 'title'));
    }

    public function test_Filter钩子可定制单个标注的信息窗内容(): void
    {
        /** @var HookManager $hooks */
        $hooks = app(HookManager::class);
        $hooks->registerFilter('cmspro.maps.marker.info', function (array $info) {
            $info['summary'] = '由外部应用补充的简介';
            return $info;
        }, 10, 'unit.extension');

        $marker = app(MarkerService::class)->create([
            'title' => '钩子点位', 'lng' => 116.397428, 'lat' => 39.90923, 'status' => 1,
        ]);
        $markers = app(MapService::class)->markers(['ids' => [$marker->id]]);

        $this->assertSame('由外部应用补充的简介', $markers[0]['summary']);
    }

    public function test_Filter钩子可覆盖渲染配置(): void
    {
        /** @var HookManager $hooks */
        $hooks = app(HookManager::class);
        $hooks->registerFilter('cmspro.maps.config', function (array $config) {
            $config['provider'] = 'baidu';
            return $config;
        }, 10, 'unit.extension');

        $config = app(MapService::class)->renderConfig();

        $this->assertSame('baidu', $config['provider']);
    }

    public function test_标注保存后触发Action钩子(): void
    {
        $called = [];
        /** @var HookManager $hooks */
        $hooks = app(HookManager::class);
        $hooks->registerAction('cmspro.maps.marker.saved', function ($marker, string $mode) use (&$called) {
            $called[] = [$marker->title, $mode];
        }, 10, 'unit.extension');

        app(MarkerService::class)->create([
            'title' => '动作钩子点位', 'lng' => 116.397428, 'lat' => 39.90923, 'status' => 1,
        ]);

        $this->assertSame([['动作钩子点位', 'create']], $called);
    }

    public function test_辅助函数可输出地图容器与初始化脚本(): void
    {
        $html = cmspro_maps_render(['height' => '420px']);

        $this->assertStringContainsString('cmspro-maps-container', $html);
        $this->assertStringContainsString('CmsproMaps.init', $html);
        $this->assertStringContainsString('420px', $html);
    }

    public function test_辅助函数可生成带参数的嵌入URL(): void
    {
        $url = cmspro_maps_embed_url(['ids' => '1,2', 'provider' => 'amap']);

        $this->assertStringContainsString('/cmspro-maps/embed', $url);
        $this->assertStringContainsString('ids=1%2C2', $url);
        $this->assertStringContainsString('provider=amap', $url);
    }

    public function test_Blade片段可被其他应用直接引入(): void
    {
        $html = view('cmspro.maps::Components.map', ['options' => ['height' => '300px']])->render();

        $this->assertStringContainsString('CmsproMaps.init', $html);
    }
}
