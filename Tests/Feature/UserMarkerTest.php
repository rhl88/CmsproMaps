<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use App\Models\User;

/**
 * 用户端「我的点位」：列表页提供新建 / 编辑 / 删除入口，
 * 新增与编辑页复用标注表单但接口指向用户端 API，且不暴露管理端附件上传能力。
 */
class UserMarkerTest extends CmsproMapsTestCase
{
    /** 列表页带「新建点位」按钮、行内编辑 / 删除操作与用户端 API 地址。 */
    public function test_我的点位页面提供新建编辑删除入口(): void
    {
        $this->actingUser();

        $this->get('/user/cmspro/maps/markers')
            ->assertOk()
            ->assertSee('新建点位', false)
            ->assertSee('lay-event="add"', false)
            ->assertSee('lay-event="edit"', false)
            ->assertSee('lay-event="del"', false)
            ->assertSee('/user/cmspro/maps/markers/create', false)
            ->assertSee("/user/cmspro/maps/markers/' + obj.data.id + '/edit", false)
            ->assertSee('/user/cmspro/maps/api/markers', false)
            // 标注名称链接到前台单点位页，路径前缀取设置项 access_path
            ->assertSee('cmspro-maps-title-link', false)
            ->assertSee("FRONT_BASE + '/' + encodeURIComponent(d.id)", false)
            ->assertSee('var FRONT_BASE = ', false);
    }

    /** 用户端新增页可访问，复用表单但使用用户端接口且不提供附件上传/选择按钮。 */
    public function test_用户端新增点位页复用表单并指向用户端接口(): void
    {
        $this->actingUser();

        $this->get('/user/cmspro/maps/markers/create')
            ->assertOk()
            ->assertSee('新增点位')
            ->assertSee('name="title"', false)
            ->assertSee('CmsproMaps.pick', false)
            ->assertSee('"/user/cmspro/maps/api/markers"', false)
            ->assertSee('"/user/login"', false)
            ->assertSee('"user-marker-table"', false)
            ->assertDontSee('id="btnUploadImage"', false)
            ->assertDontSee('id="btnPickImage"', false)
            ->assertDontSee('id="imageFileInput"', false);
    }

    /** 本人可访问编辑页并回填；他人点位不可访问。 */
    public function test_编辑页仅本人可访问(): void
    {
        $owner = $this->actingUser();
        $marker = MapMarker::create([
            'title' => '本人点位', 'lng' => 116.397428, 'lat' => 39.90923, 'status' => 1, 'user_id' => $owner->id,
        ]);

        $this->get('/user/cmspro/maps/markers/' . $marker->id . '/edit')
            ->assertOk()
            ->assertSee('编辑点位')
            ->assertSee('"/user/cmspro/maps/api/markers"', false);

        $other = User::create([
            'username' => 'other_' . uniqid(),
            'password' => bcrypt('123456'),
            'status'   => 1,
        ]);
        $this->actingAs($other, 'web');
        $this->get('/user/cmspro/maps/markers/' . $marker->id . '/edit')
            ->assertDontSee('本人点位');
    }

    /** 设置页「基本设置」提供用户端开关；关闭后菜单禁用且用户端路由拒绝访问，重新开启后恢复。 */
    public function test_用户端开关控制菜单状态与访问(): void
    {
        $admin = $this->actingAdmin();
        $menuId = \Illuminate\Support\Facades\DB::table('admin_menus')->insertGetId([
            'parent_id'     => 0,
            'name'          => '我的地图',
            'icon'          => 'fa fa-map',
            'path'          => '',
            'type'          => 1,
            'visible'       => 1,
            'sort'          => 120,
            'status'        => 1,
            'terminal_type' => 'user',
            'app_id'        => 'cmspro.maps',
            'create_time'   => now(),
            'update_time'   => now(),
        ]);

        $this->get('/admin/cmspro/maps/settings')
            ->assertOk()
            ->assertSee('基本设置')
            ->assertSee('用户端开关')
            ->assertSee('name="user_enabled"', false);

        $this->putJson('/admin/cmspro/maps/api/settings', ['user_enabled' => '0'])
            ->assertOk()
            ->assertJson(['code' => 0]);
        $this->assertFalse(app(\App\Apps\CmsproMaps\Services\SettingService::class)->userEnabled());
        $this->assertSame(0, (int) \Illuminate\Support\Facades\DB::table('admin_menus')->where('id', $menuId)->value('status'));

        $user = $this->actingUser();
        $this->get('/user/cmspro/maps/markers')->assertStatus(403);
        $this->getJson('/user/cmspro/maps/api/markers')->assertJson(['code' => 40301]);

        $this->actingAs($admin, 'admin');
        $this->putJson('/admin/cmspro/maps/api/settings', ['user_enabled' => '1'])
            ->assertOk()
            ->assertJson(['code' => 0]);
        $this->assertTrue(app(\App\Apps\CmsproMaps\Services\SettingService::class)->userEnabled());
        $this->assertSame(1, (int) \Illuminate\Support\Facades\DB::table('admin_menus')->where('id', $menuId)->value('status'));

        $this->actingAs($user, 'web');
        $this->get('/user/cmspro/maps/markers')->assertOk();
    }

    /** 用户端详情接口仅本人可见，新增 / 修改 / 删除均归属本人且可闭环。 */
    public function test_用户端新增编辑删除接口归属本人(): void
    {
        $owner = $this->actingUser();

        $created = $this->postJson('/user/cmspro/maps/api/markers', [
            'title' => '新点位', 'lng' => 113.3556, 'lat' => 23.25, 'status' => 1,
        ])->assertOk()->assertJson(['code' => 0]);
        $id = (int) $created->json('data.id');
        $marker = MapMarker::find($id);
        $this->assertNotNull($marker);
        $this->assertSame((int) $owner->id, (int) $marker->user_id);

        $this->getJson('/user/cmspro/maps/api/markers/' . $id)
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.title', '新点位');

        $this->putJson('/user/cmspro/maps/api/markers/' . $id, ['title' => '改后的点位'])
            ->assertOk()
            ->assertJson(['code' => 0]);
        $this->assertSame('改后的点位', $marker->fresh()->title);

        $other = User::create([
            'username' => 'other_' . uniqid(),
            'password' => bcrypt('123456'),
            'status'   => 1,
        ]);
        $this->actingAs($other, 'web');
        $this->getJson('/user/cmspro/maps/api/markers/' . $id)->assertJson(['code' => 40401]);
        $this->putJson('/user/cmspro/maps/api/markers/' . $id, ['title' => '越权'])->assertJson(['code' => 40401]);
        $this->deleteJson('/user/cmspro/maps/api/markers/' . $id)->assertJson(['code' => 40401]);
    }
}