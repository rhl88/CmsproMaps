<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Services\SettingService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 前台单点位页「标注详情」回归测试。
 *
 * 后台点击标注名称打开 /{前缀}/{id} 时，页面必须直接展示该标注的文字信息，
 * 地图以该点位为中心并自动打开信息窗；标注不存在或停用时给出友好提示。
 */
class MarkerDetailPageTest extends CmsproMapsTestCase
{
    /** @param array<string,mixed> $overrides */
    private function marker(array $overrides = []): MapMarker
    {
        return MapMarker::create(array_merge([
            'title'    => '测试门店',
            'lng'      => 116.397428,
            'lat'      => 39.90923,
            'address'  => '北京市海淀区中关村大街 1 号',
            'contact'  => '张经理',
            'phone'    => '13800138000',
            'summary'  => '营业时间 09:00-18:00',
            'link_url' => 'https://www.cmspro.cn/store/1',
            'image'    => 'https://www.cmspro.cn/store/1.jpg',
            'extra'    => '支持停车',
            'status'   => 1,
        ], $overrides));
    }

    /** 框架响应并非 View 实例，配置断言改为解析页面注入的 JSON。 */
    private function pageConfig(string $url): array
    {
        $html = (string) $this->get($url)->assertOk()->getContent();
        if (! preg_match('/var config = (\{.*\});/', $html, $matches)) {
            $this->fail('页面未注入地图配置：' . $url);
        }

        return (array) json_decode($matches[1], true);
    }

    /** 详情卡片字段集合与现有信息窗一致：标题、图片、地址、联系人、电话、简介、扩展信息、跳转链接。 */
    public function test_单点位页直接展示全部标注信息(): void
    {
        $marker = $this->marker();

        $this->get('/cmspro-maps/' . $marker->id)
            ->assertOk()
            ->assertSee('cmspro-maps-detail', false)
            ->assertSee('测试门店', false)
            ->assertSee('北京市海淀区中关村大街 1 号', false)
            ->assertSee('张经理', false)
            ->assertSee('13800138000', false)
            ->assertSee('营业时间 09:00-18:00', false)
            ->assertSee('支持停车', false)
            ->assertSee('https://www.cmspro.cn/store/1.jpg', false)
            ->assertSee('https://www.cmspro.cn/store/1', false);
    }

    /** 首页仍只渲染地图，不出现单点位详情卡片。 */
    public function test_首页不显示单点位详情卡片(): void
    {
        $this->marker();

        $this->get('/cmspro-maps')
            ->assertOk()
            ->assertDontSee('cmspro-maps-detail', false);
    }

    /** 单点位页必须以目标点位为中心，避免标注落在视野外。 */
    public function test_单点位页地图中心为该标注坐标(): void
    {
        $marker = $this->marker();
        $config = $this->pageConfig('/cmspro-maps/' . $marker->id);

        $this->assertCount(1, $config['markers']);
        $this->assertSame($config['markers'][0]['lng'], $config['center']['lng']);
        $this->assertSame($config['markers'][0]['lat'], $config['center']['lat']);
    }

    /** 百度底图为 BD-09，中心点必须与转换后的点位同坐标系，禁止二次转换。 */
    public function test_百度厂商下中心点与点位坐标同为BD09(): void
    {
        app(SettingService::class)->set([
            'provider'    => 'baidu',
            'baidu_js_ak' => 'TEST-PLACEHOLDER-AK',
        ]);
        $marker = $this->marker();
        $config = $this->pageConfig('/cmspro-maps/' . $marker->id);

        $this->assertSame('baidu', $config['provider']);
        $this->assertSame($config['markers'][0]['lng'], $config['center']['lng']);
        $this->assertSame($config['markers'][0]['lat'], $config['center']['lat']);
        $this->assertGreaterThan($marker->lng, $config['markers'][0]['lng']);
    }

    /** 单点位页要求组件在地图就绪后自动打开该点位信息窗。 */
    public function test_单点位页开启自动打开信息窗(): void
    {
        $marker = $this->marker();
        $config = $this->pageConfig('/cmspro-maps/' . $marker->id);

        $this->assertTrue($config['autoOpenInfo']);
    }

    /** 首页不自动弹信息窗，保持原有交互。 */
    public function test_首页不开启自动打开信息窗(): void
    {
        $config = $this->pageConfig('/cmspro-maps');

        $this->assertFalse($config['autoOpenInfo'] ?? false);
    }

    /** 标注不存在时给出友好提示，不显示空地图、不抛异常。 */
    public function test_标注不存在时显示友好提示(): void
    {
        $this->get('/cmspro-maps/999999')
            ->assertOk()
            ->assertSee('该标注不存在或已停用', false)
            ->assertDontSee('cmspro-maps-detail', false)
            ->assertDontSee('CmsproMaps.init', false);
    }

    /** 标注被停用时不泄漏信息，与不存在的处理一致。 */
    public function test_标注停用时显示友好提示(): void
    {
        $marker = $this->marker(['status' => 0, 'title' => '已停用门店']);

        $this->get('/cmspro-maps/' . $marker->id)
            ->assertOk()
            ->assertSee('该标注不存在或已停用', false)
            ->assertDontSee('已停用门店', false);
    }

    /** 标注文本进入详情卡片前必须转义，避免存储型 XSS。 */
    public function test_标注文本经HTML转义(): void
    {
        $marker = $this->marker([
            'title'   => '<script>alert(1)</script>',
            'address' => '<img src=x onerror=alert(2)>',
        ]);

        $this->get('/cmspro-maps/' . $marker->id)
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(2)>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    /** 图片与跳转链接仅允许 http(s)，与信息窗的安全规则一致。 */
    public function test_非http协议的图片与链接不输出(): void
    {
        $marker = $this->marker([
            'image'    => 'javascript:alert(1)',
            'link_url' => 'javascript:alert(2)',
        ]);

        $this->get('/cmspro-maps/' . $marker->id)
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false)
            ->assertDontSee('javascript:alert(2)', false);
    }

    /** 附件管理返回的本站相对路径图片（/uploads/...）应在前台配置与单点位详情卡片正常输出。 */
    public function test_附件相对路径图片在前台正常输出(): void
    {
        $marker = $this->marker(['image' => '/uploads/niuren.inkblog/2026/12/14/demo.jpg']);

        $this->get('/cmspro-maps/' . $marker->id)
            ->assertOk()
            ->assertSee('src="/uploads/niuren.inkblog/2026/12/14/demo.jpg"', false);

        $homeConfig = $this->pageConfig('/cmspro-maps');
        $this->assertSame('/uploads/niuren.inkblog/2026/12/14/demo.jpg', $homeConfig['markers'][0]['image'] ?? null);
    }

    /** 协议相对地址（//）与伪协议仍被拒绝，不进入前台输出。 */
    public function test_协议相对图片地址被拒绝(): void
    {
        $marker = $this->marker(['image' => '//evil.example.com/a.jpg']);

        $this->get('/cmspro-maps/' . $marker->id)
            ->assertOk()
            ->assertDontSee('src="//evil.example.com/a.jpg"', false);
    }

    /** 前端信息窗图片白名单支持相对根路径，且组件内联样式与 CSS 强制限制图片最大高度并优化布局。 */
    public function test_前端信息窗图片支持附件相对路径(): void
    {
        $js = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/js/cmspro-maps.js'));
        $css = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/css/cmspro-maps.css'));

        $this->assertStringContainsString('function safeImageUrl(url)', $js);
        $this->assertStringContainsString('safeImageUrl(info.image)', $js);
        $this->assertStringNotContainsString('var image = safeUrl(info.image);', $js);
        // 图片容器与内联最大高度兜底，防止厂商 SDK 样式把长图撑满信息窗
        $this->assertStringContainsString('cmspro-maps-info-media', $js);
        $this->assertStringContainsString('max-height:140px;object-fit:cover', $js);
        $this->assertStringContainsString('.cmspro-maps-info .cmspro-maps-info-image', $css);
        $this->assertStringContainsString('max-height: 140px !important;', $css);
        $this->assertStringContainsString('.cmspro-maps-info-body', $css);
        $this->assertStringContainsString('.cmspro-maps-info-row {', $css);
        $this->assertStringContainsString('display: flex;', $css);
    }

    /** 前端组件三家 SDK 均需支持自动打开信息窗。 */
    public function test_前端组件三家SDK均支持自动打开信息窗(): void
    {
        $js = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/js/cmspro-maps.js'));

        $this->assertStringContainsString('autoOpenInfo: config.autoOpenInfo === true', $js);
        $this->assertGreaterThanOrEqual(
            4,
            substr_count($js, 'config.autoOpenInfo'),
            '三家 SDK 渲染分支均需按 autoOpenInfo 自动打开信息窗'
        );
    }
}
