<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;

/**
 * 标注表单「信息窗图片」上传功能。
 *
 * 覆盖：上传按钮 / 文件输入 / 预览图与移除按钮位于标注信息 Tab、地址输入框仍随表单提交、
 * 脚本走系统附件上传接口并回填地址刷新预览、编辑页同样带上传控件与预览回填。
 */
class MarkerFormImageUploadTest extends CmsproMapsTestCase
{
    /** 标注信息 Tab 内带图片上传控件，地址输入框保持 name="image" 随表单提交。 */
    public function test_信息窗图片带上传控件且位于标注信息Tab(): void
    {
        $this->actingAdmin();

        $html = $this->get('/admin/cmspro/maps/markers/create')->assertOk()->getContent();

        $infoTabStart = strpos($html, '<div class="layui-tab-item">');
        $this->assertNotFalse($infoTabStart, '未找到标注信息 Tab');
        $infoTab = substr($html, $infoTabStart);

        foreach (['name="image"', 'id="image"', 'id="btnUploadImage"', 'id="imageFileInput"',
                     'id="imagePreviewBox"', 'id="imagePreview"', 'id="btnRemoveImage"'] as $needle) {
            $this->assertStringContainsString($needle, $infoTab, '标注信息 Tab 缺少：' . $needle);
        }
        $this->assertStringContainsString('accept="image/*"', $infoTab);
        // 文件输入不参与表单提交，避免把二进制文件随标注 JSON 一并 POST
        $this->assertStringNotContainsString('name="imageFileInput"', $html);
        $this->assertStringNotContainsString('name="files', $html);
        // 上传控件不在「地图信息」Tab
        $mapTab = substr($html, 0, $infoTabStart);
        $this->assertStringNotContainsString('id="btnUploadImage"', $mapTab);
    }

    /** 上传脚本调用系统附件接口，成功后回填地址并刷新预览，支持移除与错误提示。 */
    public function test_上传脚本调用附件接口并回填预览(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('function uploadImage(fileInput)', false)
            ->assertSee('function syncImagePreview()', false)
            ->assertSee("'/api/admin/attachments/upload'", false)
            ->assertSee("formData.append('files[]', file)", false)
            ->assertSee('processData: false', false)
            ->assertSee('contentType: false', false)
            ->assertSee("$('#image').val(success[0].url)", false)
            ->assertSee('syncImagePreview();', false)
            ->assertSee("$('#btnUploadImage').on('click'", false)
            ->assertSee("$('#imageFileInput').on('change'", false)
            ->assertSee("$('#btnRemoveImage').on('click'", false)
            ->assertSee("$('#image').on('input change', syncImagePreview)", false)
            ->assertSee('failed[0] && failed[0].message', false);
    }

    /** 编辑页同样带上传控件，回填后刷新图片预览。 */
    public function test_编辑页同样带上传控件并回填预览(): void
    {
        $this->actingAdmin();
        $marker = \App\Apps\CmsproMaps\Models\MapMarker::create([
            'title'  => '测试点位',
            'lng'    => 116.397428,
            'lat'    => 39.90923,
            'image'  => 'https://example.com/demo.jpg',
            'status' => 1,
            'sort'   => 0,
        ]);

        $html = $this->get('/admin/cmspro/maps/markers/' . $marker->id . '/edit')->assertOk()->getContent();

        $this->assertStringContainsString('id="btnUploadImage"', $html);
        $this->assertStringContainsString('id="imageFileInput"', $html);
        $this->assertStringContainsString('id="imagePreviewBox"', $html);
        // 编辑回填 form.val 后刷新预览
        $this->assertMatchesRegularExpression('/form\.val\(\'markerForm\', res\.data\);.*?syncImagePreview\(\);/s', $html);
    }

    /** 预览仅渲染 http(s) 地址，非 http(s) 协议不渲染图片。 */
    public function test_预览仅渲染http链接(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('/^https?:\/\//i.test(url)', false);
    }
}