<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Services\SettingService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 百度地图 JavaScript API GL 异步加载回归测试。
 *
 * 百度 api 端点不带 callback 时返回 document.write 引导脚本，
 * 动态插入的脚本中 document.write 会被浏览器忽略，导致 BMapGL 永远不存在。
 * 官方方案：URL 带 callback，SDK 就绪后由百度调用回调。
 */
class BaiduSdkLoadTest extends CmsproMapsTestCase
{
    /** 服务端生成的 SDK 地址必须带回调参数，且能注入到前台页面。 */
    public function test_百度配置注入前台页面时带异步回调(): void
    {
        app(SettingService::class)->set([
            'provider'    => 'baidu',
            'baidu_js_ak' => 'TEST-PLACEHOLDER-AK',
        ]);

        $this->get('/cmspro-maps')
            ->assertOk()
            ->assertSee('callback=__cmsproMapsBaiduReady', false)
            ->assertSee('"provider":"baidu"', false);
    }

    /** 组件必须等百度官方回调触发，不能靠 script.onload 判定就绪。 */
    public function test_前端按百度官方回调判定SDK就绪(): void
    {
        $js = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/js/cmspro-maps.js'));

        $this->assertStringContainsString("var BAIDU_CALLBACK = '__cmsproMapsBaiduReady';", $js);
        $this->assertStringContainsString('global[BAIDU_CALLBACK] = function ()', $js);
        $this->assertStringContainsString("if (provider === 'baidu') { return; }", $js, '百度引导脚本 onload 时 SDK 尚未加载完成');
        $this->assertStringContainsString('delete global[BAIDU_CALLBACK]', $js, '回调结束后需清理全局函数');
        $this->assertStringNotContainsString('document.write', $js);
    }

    /** 回调永不触发时必须有超时兜底，避免 Promise 永久挂起。 */
    public function test_百度SDK加载有超时兜底(): void
    {
        $js = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/js/cmspro-maps.js'));

        $this->assertStringContainsString('BAIDU_SDK_TIMEOUT', $js);
        $this->assertStringContainsString('SDK 加载超时', $js);
        $this->assertStringContainsString('global.clearTimeout(timer)', $js);
    }

    /**
     * 带回调时百度引导脚本会先写入空的 window.BMapGL 占位对象并挂载 apiLoad，
     * 真正 SDK 要等 getscript 执行完才填充构造器；只判对象存在会误判就绪。
     */
    public function test_百度就绪判定不会被引导脚本的空占位对象误判(): void
    {
        $js = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/js/cmspro-maps.js'));

        $this->assertStringContainsString("typeof api.Map === 'function'", $js);
        $this->assertStringContainsString('isSdkReady(provider, getApi(provider))', $js);
        $this->assertStringContainsString('isSdkReady(provider, api)', $js);
    }

    /** 扩展应用自行传入旧版百度地址时，组件也自动补齐回调参数。 */
    public function test_扩展方传入旧版百度地址时自动补齐回调(): void
    {
        $js = (string) file_get_contents(base_path('app/Apps/CmsproMaps/Assets/js/cmspro-maps.js'));

        $this->assertStringContainsString('function ensureBaiduCallback(url)', $js);
        $this->assertStringContainsString("'callback=' + BAIDU_CALLBACK", $js);
        $this->assertStringContainsString('isBaidu ? ensureBaiduCallback(config.sdkUrl) : config.sdkUrl', $js);
    }
}
