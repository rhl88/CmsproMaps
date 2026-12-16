<?php

namespace App\Apps\CmsproMaps\Tests\Feature;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use App\Models\ConfigItem;

/**
 * 后台标注 CRUD 功能测试：验证、日期格式、权限与三终端数据隔离。
 */
class MarkerCrudTest extends CmsproMapsTestCase
{
    public function test_后台标注列表页可访问(): void
    {
        $this->actingAdmin();

        $this->get('/admin/cmspro/maps/markers')->assertOk()->assertSee('标注管理');
    }

    public function test_后台列表接口返回Layui结构(): void
    {
        $this->actingAdmin();
        MapMarker::create($this->markerData(['title' => '总部']));

        $res = $this->getJson('/admin/cmspro/maps/api/markers');

        $res->assertOk()->assertJson(['code' => 0]);
        $this->assertSame(1, $res->json('count'));
        $this->assertSame('总部', $res->json('data.0.title'));
    }

    public function test_新增标注成功且日期为YmdHis格式(): void
    {
        $this->actingAdmin();

        $res = $this->postJson('/admin/cmspro/maps/api/markers', $this->markerData());

        $res->assertOk()->assertJson(['code' => 0]);
        $this->assertDatabaseHas('app_cmspro_maps_markers', ['title' => '测试点位']);

        $created = MapMarker::where('title', '测试点位')->first();
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string) $created->create_time);
        $this->assertStringNotContainsString('T', (string) $created->create_time);
    }

    public function test_标题为空被拦截且不落库(): void
    {
        $this->actingAdmin();

        $res = $this->postJson('/admin/cmspro/maps/api/markers', $this->markerData(['title' => '']));

        $this->assertSame(40001, $res->json('code'));
        $this->assertSame(0, MapMarker::count());
    }

    public function test_非法经纬度被拦截(): void
    {
        $this->actingAdmin();

        $res = $this->postJson('/admin/cmspro/maps/api/markers', $this->markerData(['lng' => 999]));

        $this->assertSame(40001, $res->json('code'));
    }

    public function test_可空字段留空时走默认值而非写入null(): void
    {
        $this->actingAdmin();

        $payload = $this->markerData();
        $payload['address'] = '';
        $payload['phone'] = '';

        $res = $this->postJson('/admin/cmspro/maps/api/markers', $payload);

        $res->assertOk()->assertJson(['code' => 0]);
        $marker = MapMarker::first();
        $this->assertSame('', $marker->address);
        $this->assertSame('', $marker->phone);
    }

    public function test_更新与删除标注(): void
    {
        $this->actingAdmin();
        $marker = MapMarker::create($this->markerData());

        $this->putJson('/admin/cmspro/maps/api/markers/' . $marker->id, ['title' => '已改名'])
            ->assertOk()->assertJson(['code' => 0]);
        $this->assertSame('已改名', $marker->fresh()->title);

        $this->deleteJson('/admin/cmspro/maps/api/markers/' . $marker->id)
            ->assertOk()->assertJson(['code' => 0]);
        $this->assertSame(0, MapMarker::count());
    }

    public function test_未登录访问后台接口被拦截(): void
    {
        $this->getJson('/admin/cmspro/maps/api/markers')->assertStatus(401);
    }

    public function test_用户端仅可见本人点位(): void
    {
        $owner = $this->actingUser();
        MapMarker::create($this->markerData(['title' => '我的点位', 'user_id' => $owner->id]));

        $other = \App\Models\User::create([
            'username' => 'other_' . uniqid(),
            'password' => bcrypt('123456'),
            'status'   => 1,
        ]);
        MapMarker::create($this->markerData(['title' => '他人点位', 'user_id' => $other->id]));

        $res = $this->getJson('/user/cmspro/maps/api/markers');

        $res->assertOk()->assertJson(['code' => 0]);
        $this->assertSame(1, $res->json('count'));
        $this->assertSame('我的点位', $res->json('data.0.title'));
    }

    /** 后台列表返回添加人：无归属用户显示「后台添加」，前台用户点位显示「前台：昵称」。 */
    public function test_后台列表显示添加人来源(): void
    {
        $this->actingAdmin();
        $owner = \App\Models\User::create([
            'username' => 'front_' . uniqid(),
            'password' => bcrypt('123456'),
            'nickname' => '张三',
            'status'   => 1,
        ]);
        MapMarker::create($this->markerData(['title' => '后台点位', 'user_id' => null]));
        MapMarker::create($this->markerData(['title' => '前台点位', 'user_id' => $owner->id]));

        $res = $this->getJson('/admin/cmspro/maps/api/markers')->assertOk()->assertJson(['code' => 0]);
        $rows = collect($res->json('data'))->keyBy('title');

        $this->assertSame('后台添加', $rows['后台点位']['creator_name']);
        $this->assertSame('admin', $rows['后台点位']['creator_type']);
        $this->assertSame('前台：张三', $rows['前台点位']['creator_name']);
        $this->assertSame('user', $rows['前台点位']['creator_type']);
    }

    public function test_应用设置保存密钥时落库为密文(): void
    {
        $this->actingAdmin();

        $res = $this->putJson('/admin/cmspro/maps/api/settings', [
            'provider'        => 'tencent',
            'tencent_js_key'  => 'SETTING-KEY',
            'default_zoom'    => '12',
        ]);

        $res->assertOk()->assertJson(['code' => 0]);
        $stored = ConfigItem::where('code', 'app_cmspro_maps_tencent_js_key')->value('value');
        $this->assertStringStartsWith('eyJpdiI6', (string) $stored);
    }

    /** 构造一条合法标注数据。 */
    private function markerData(array $override = []): array
    {
        return array_merge([
            'title'   => '测试点位',
            'lng'     => 116.397428,
            'lat'     => 39.90923,
            'address' => '北京市东城区',
            'status'  => 1,
        ], $override);
    }
}
