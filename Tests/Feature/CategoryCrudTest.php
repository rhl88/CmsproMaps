<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Models\MapCategory;
use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Services\CategoryService;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use App\Models\AdminRole;
use App\Models\AdminUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 分类管理回归测试。
 *
 * 覆盖：分类表结构、CRUD、名称唯一、改名同步标注名称快照、
 * 删除引用拦截、权限复用、下拉选项、存量导入、按 ID/名称筛选兼容。
 */
class CategoryCrudTest extends CmsproMapsTestCase
{
    public function test_安装后分类表与标注关联列存在(): void
    {
        $this->assertTrue(Schema::hasTable('app_cmspro_maps_categories'));
        $this->assertTrue(Schema::hasColumn('app_cmspro_maps_markers', 'category_id'));
    }

    public function test_新增分类并出现在下拉选项(): void
    {
        $this->actingAdmin();

        $this->postJson('/admin/cmspro/maps/api/categories', [
            'name' => '门店', 'sort' => 5, 'status' => 1,
        ])->assertOk()->assertJson(['code' => 0]);

        $this->assertDatabaseHas('app_cmspro_maps_categories', ['name' => '门店']);

        $res = $this->getJson('/admin/cmspro/maps/api/categories/options')->assertOk();
        $this->assertStringContainsString('门店', json_encode($res->json('data'), JSON_UNESCAPED_UNICODE));
    }

    public function test_分类名称必填且不可重复(): void
    {
        $this->actingAdmin();

        $this->postJson('/admin/cmspro/maps/api/categories', ['name' => ''])
            ->assertOk()->assertJson(['code' => 40001]);

        $this->postJson('/admin/cmspro/maps/api/categories', ['name' => '门店'])
            ->assertOk()->assertJson(['code' => 0]);
        $this->postJson('/admin/cmspro/maps/api/categories', ['name' => '门店'])
            ->assertOk()->assertJson(['code' => 40001]);

        $this->assertSame(1, MapCategory::where('name', '门店')->count());
    }

    public function test_新增标注传分类ID会写入名称快照(): void
    {
        $this->actingAdmin();
        $categoryId = $this->createCategory('门店');

        $this->postJson('/admin/cmspro/maps/api/markers', $this->markerData([
            'category_id' => $categoryId,
        ]))->assertOk()->assertJson(['code' => 0]);

        $marker = MapMarker::first();
        $this->assertSame($categoryId, (int) $marker->category_id);
        $this->assertSame('门店', $marker->category);
    }

    public function test_改名同步更新关联标注的名称快照(): void
    {
        $this->actingAdmin();
        $categoryId = $this->createCategory('门店');
        MapMarker::create($this->markerData([
            'category'    => '门店',
            'category_id' => $categoryId,
        ]));

        $this->putJson('/admin/cmspro/maps/api/categories/' . $categoryId, ['name' => '直营门店'])
            ->assertOk()->assertJson(['code' => 0]);

        $this->assertSame('直营门店', MapMarker::first()->category);
    }

    public function test_仍被标注引用的分类禁止删除(): void
    {
        $this->actingAdmin();
        $categoryId = $this->createCategory('门店');
        MapMarker::create($this->markerData([
            'category'    => '门店',
            'category_id' => $categoryId,
        ]));

        $res = $this->deleteJson('/admin/cmspro/maps/api/categories/' . $categoryId)->assertOk();
        $this->assertSame(40001, $res->json('code'));
        $this->assertDatabaseHas('app_cmspro_maps_categories', ['id' => $categoryId]);
    }

    public function test_未被引用的分类可以删除(): void
    {
        $this->actingAdmin();
        $categoryId = $this->createCategory('空分类');

        $this->deleteJson('/admin/cmspro/maps/api/categories/' . $categoryId)
            ->assertOk()->assertJson(['code' => 0]);

        $this->assertDatabaseMissing('app_cmspro_maps_categories', ['id' => $categoryId]);
    }

    public function test_无权限管理员不能新增分类(): void
    {
        $admin = AdminUser::create([
            'username' => 'cat_guest_' . uniqid(),
            'password' => bcrypt('123456'),
            'name'     => '无权限管理员',
            'status'   => 1,
        ]);
        $role = AdminRole::create([
            'code'        => 'cat_guest',
            'name'        => '分类访客',
            'description' => '仅用于分类权限拦截回归',
            'parent_id'   => 0,
            'sort'        => 0,
            'status'      => 1,
        ]);
        $admin->roles()->attach($role->id);
        $this->actingAs($admin, 'admin');

        $this->postJson('/admin/cmspro/maps/api/categories', ['name' => '越权分类'])
            ->assertOk()->assertJson(['code' => 40301]);
        $this->assertDatabaseMissing('app_cmspro_maps_categories', ['name' => '越权分类']);
    }

    public function test_存量分类自动导入并回填关联ID(): void
    {
        DB::table('app_cmspro_maps_markers')->insert($this->markerData([
            'category'    => '历史分类',
            'category_id' => null,
        ]));

        app(CategoryService::class)->importLegacyCategories();

        $categoryId = MapCategory::where('name', '历史分类')->value('id');
        $this->assertNotNull($categoryId);
        $this->assertSame((int) $categoryId, (int) MapMarker::first()->category_id);
        $this->assertSame('历史分类', MapMarker::first()->category);
    }

    public function test_按分类ID与按名称筛选结果一致(): void
    {
        $this->actingAdmin();
        $categoryId = $this->createCategory('门店');
        MapMarker::create($this->markerData([
            'title'       => '门店点位',
            'category'    => '门店',
            'category_id' => $categoryId,
        ]));
        MapMarker::create($this->markerData(['title' => '其他点位']));

        $byId = $this->getJson('/admin/cmspro/maps/api/markers?category=' . $categoryId)
            ->assertOk()->json('data');
        $byName = $this->getJson('/admin/cmspro/maps/api/markers?category=' . urlencode('门店'))
            ->assertOk()->json('data');

        $this->assertCount(1, $byId);
        $this->assertSame($byId[0]['id'], $byName[0]['id']);
    }

    /** 直接构造一条合法标注数据。 */
    private function markerData(array $override = []): array
    {
        return array_merge([
            'title'   => '测试点位',
            'lng'     => 116.397428,
            'lat'     => 39.90923,
            'status'  => 1,
            'sort'    => 0,
        ], $override);
    }

    /** 通过接口创建一个分类并返回 ID。 */
    private function createCategory(string $name): int
    {
        $this->postJson('/admin/cmspro/maps/api/categories', ['name' => $name])
            ->assertOk()->assertJson(['code' => 0]);

        return (int) MapCategory::where('name', $name)->value('id');
    }
}
