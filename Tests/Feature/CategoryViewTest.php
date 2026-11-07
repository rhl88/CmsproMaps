<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Models\MapCategory;
use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Services\CategoryService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use App\Models\AdminRole;
use App\Models\AdminUser;

/**
 * 分类管理视图回归测试。
 *
 * 覆盖：分类管理弹窗页结构、增删改查入口与权限、列表页分类搜索下拉、
 * 搜索行最右侧入口按钮、弹窗关闭后刷新、标注表单分类 ID 下拉及停用分类边界。
 */
class CategoryViewTest extends CmsproMapsTestCase
{
    /** 分类管理页是 iframe 独立页面，必须自带完整 HTML 与公共 CSS / JS。 */
    public function test_分类管理页渲染完整HTML与表格容器(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/categories')
            ->assertOk()
            ->assertSee('<!DOCTYPE html>', false)
            ->assertSee('CmsProUi/component/pear/css/pear.css', false)
            ->assertSee('CmsProUi/component/layui/layui.js', false)
            ->assertSee('id="category-table"', false)
            ->assertSee("request: { pageName: 'page', limitName: 'per_page' }", false)
            ->assertSee('skin: false', false);
    }

    /** 弹窗内必须提供增、删、改、查四类接口调用，删除带二次确认。 */
    public function test_分类管理页提供增删改查入口(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/categories')
            ->assertOk()
            ->assertSee("'/admin/cmspro/maps/api/categories'", false)
            ->assertSee("'/admin/cmspro/maps/api/categories/' +", false)
            ->assertSee("'POST'", false)
            ->assertSee("'PUT'", false)
            ->assertSee("'DELETE'", false)
            ->assertSee('layer.confirm(', false)
            ->assertSee('icon: 3', false);
    }

    /** 分类复用标注权限，按钮按权限码隐藏。 */
    public function test_分类管理页按钮带标注权限码(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/categories')
            ->assertOk()
            ->assertSee('data-permission="cmspro.maps.marker.create"', false)
            ->assertSee('data-permission="cmspro.maps.marker.update"', false)
            ->assertSee('data-permission="cmspro.maps.marker.delete"', false)
            ->assertSee('hidePermButtons()', false);
    }

    /** 搜索条件中的分类改为下拉，默认「全部」，不再允许自由输入。 */
    public function test_列表搜索条件分类为下拉且默认全部(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers')
            ->assertOk()
            ->assertSee('<select name="category" id="category"', false)
            ->assertSee('<option value="">全部</option>', false)
            ->assertDontSee('type="text" name="category"', false)
            ->assertDontSee('placeholder="请输入分类"', false);
    }

    /** 下拉初始选项由服务端按分类表注入，首屏无需等待接口。 */
    public function test_列表分类下拉选项来自分类表(): void
    {
        $this->actingAdmin();
        $categoryId = $this->createCategory('门店');

        $this->get('/admin/cmspro/maps/markers')
            ->assertOk()
            ->assertSee('<option value="' . $categoryId . '">门店</option>', false);
    }

    /** 分类名属于用户输入，注入下拉时必须经 HTML 转义。 */
    public function test_列表分类下拉名称经HTML转义(): void
    {
        $this->actingAdmin();
        app(CategoryService::class)->create(['name' => '<script>x</script>']);

        $this->get('/admin/cmspro/maps/markers')
            ->assertOk()
            ->assertSee('&lt;script&gt;x&lt;/script&gt;', false)
            ->assertDontSee('<script>x</script>', false);
    }

    /** 「分类管理」按钮必须位于搜索表单同一行、且在最右侧。 */
    public function test_分类管理按钮位于搜索行最右侧(): void
    {
        $this->actingAdmin();

        $html = $this->get('/admin/cmspro/maps/markers')->assertOk()->getContent();
        $formStart = strpos($html, '<form class="layui-form" lay-filter="searchForm">');
        $formEnd = strpos($html, '</form>', $formStart === false ? 0 : $formStart);
        $searchPos = strpos($html, 'id="btnSearch"');
        $categoryPos = strpos($html, 'id="btnCategory"');

        $this->assertNotFalse($formStart, '搜索表单不存在');
        $this->assertNotFalse($formEnd, '搜索表单未闭合');
        $this->assertNotFalse($searchPos, '搜索按钮不存在');
        $this->assertNotFalse($categoryPos, '分类管理按钮不存在');
        $this->assertGreaterThan($formStart, $categoryPos, '分类管理按钮不在搜索表单内');
        $this->assertLessThan($formEnd, $categoryPos, '分类管理按钮不在搜索表单内');
        $this->assertGreaterThan($searchPos, $categoryPos, '分类管理按钮未排在搜索按钮右侧');
        $this->assertStringContainsString('float:right', $html, '分类管理按钮未右浮动');
    }

    /** 点击按钮以 iframe 打开分类管理页，关闭后刷新分类下拉。 */
    public function test_分类管理弹窗关闭后刷新分类下拉(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers')
            ->assertOk()
            ->assertSee("content: '/admin/cmspro/maps/categories'", false)
            ->assertSee("'/admin/cmspro/maps/api/categories/options'", false)
            ->assertSee('refreshCategoryOptions()', false);
    }

    /** 新增标注时分类改为「分类 ID」下拉，不再有自由输入框。 */
    public function test_标注表单分类改为分类ID下拉(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('<select name="category_id" id="category_id"', false)
            ->assertSee('<option value="">请选择分类</option>', false)
            ->assertDontSee('type="text" name="category"', false)
            ->assertDontSee('placeholder="请输入分类"', false);
    }

    /** 表单下拉选项同样来自分类表。 */
    public function test_标注表单下拉选项来自分类表(): void
    {
        $this->actingAdmin();
        $categoryId = $this->createCategory('服务中心');

        $this->get('/admin/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('<option value="' . $categoryId . '">服务中心</option>', false);
    }

    /** 编辑回填时当前分类应处于选中态，避免保存时被静默清空。 */
    public function test_编辑表单选中当前分类(): void
    {
        $this->actingAdmin();
        $categoryId = $this->createCategory('门店');
        $marker = MapMarker::create($this->markerData([
            'category'    => '门店',
            'category_id' => $categoryId,
        ]));

        $this->get('/admin/cmspro/maps/markers/' . $marker->id . '/edit')
            ->assertOk()
            ->assertSee('<option value="' . $categoryId . '" selected>门店</option>', false);
    }

    /** 分类被停用后仍在编辑页保留可选项，防止旧标注分类丢失。 */
    public function test_编辑表单保留已停用分类选项(): void
    {
        $this->actingAdmin();
        $categoryId = $this->createCategory('停用分类');
        MapCategory::where('id', $categoryId)->update(['status' => 0]);
        $marker = MapMarker::create($this->markerData([
            'category'    => '停用分类',
            'category_id' => $categoryId,
        ]));

        $this->get('/admin/cmspro/maps/markers/' . $marker->id . '/edit')
            ->assertOk()
            ->assertSee('<option value="' . $categoryId . '" selected>停用分类（已停用）</option>', false);
    }

    /** 复用标注查看权限：无权限管理员不能打开分类管理页。 */
    public function test_无查看权限时分类管理页返回403(): void
    {
        $admin = AdminUser::create([
            'username' => 'view_guest_' . uniqid(),
            'password' => bcrypt('123456'),
            'name'     => '无权限管理员',
            'status'   => 1,
        ]);
        $role = AdminRole::create([
            'code'        => 'view_guest_' . uniqid(),
            'name'        => '分类查看访客',
            'description' => '仅用于分类页面权限回归',
            'parent_id'   => 0,
            'sort'        => 0,
            'status'      => 1,
        ]);
        $admin->roles()->attach($role->id);
        $this->actingAs($admin, 'admin');

        $this->get('/admin/cmspro/maps/categories')->assertStatus(403);
    }

    /** 服务层创建分类并返回 ID。 */
    private function createCategory(string $name): int
    {
        return (int) app(CategoryService::class)->create(['name' => $name, 'status' => 1])->id;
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
