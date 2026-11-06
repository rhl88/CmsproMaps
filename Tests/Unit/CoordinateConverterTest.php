<?php

namespace App\Apps\CmsproMaps\Tests\Unit;

use App\Apps\CmsproMaps\Services\CoordinateConverter;
use App\Apps\CmsproMaps\Tests\CmsproMapsTestCase;
use InvalidArgumentException;

/**
 * 坐标转换单元测试：定义「统一内部坐标系为 GCJ-02」的正确性。
 */
class CoordinateConverterTest extends CmsproMapsTestCase
{
    public function test_GCJ02与BD09往返转换误差在容差内(): void
    {
        [$lng, $lat] = [116.397428, 39.90923];

        $bd = CoordinateConverter::gcj02ToBd09($lng, $lat);
        $back = CoordinateConverter::bd09ToGcj02($bd['lng'], $bd['lat']);

        $this->assertLessThan(0.000001, abs($lng - $back['lng']));
        $this->assertLessThan(0.000001, abs($lat - $back['lat']));
    }

    public function test_WGS84与GCJ02互转在境内产生偏移且可逆(): void
    {
        [$lng, $lat] = [116.397428, 39.90923];

        $gcj = CoordinateConverter::wgs84ToGcj02($lng, $lat);
        $this->assertGreaterThan(0.0001, abs($gcj['lng'] - $lng) + abs($gcj['lat'] - $lat));

        $back = CoordinateConverter::gcj02ToWgs84($gcj['lng'], $gcj['lat']);
        $this->assertLessThan(0.00001, abs($lng - $back['lng']));
        $this->assertLessThan(0.00001, abs($lat - $back['lat']));
    }

    public function test_境外坐标不做国测局偏移(): void
    {
        // 东京坐标：境外，按标准算法不做偏移
        $gcj = CoordinateConverter::wgs84ToGcj02(139.6917, 35.6895);

        $this->assertSame(139.6917, $gcj['lng']);
        $this->assertSame(35.6895, $gcj['lat']);
    }

    public function test_百度目标坐标系为BD09_高德腾讯保持GCJ02(): void
    {
        [$lng, $lat] = [116.397428, 39.90923];

        $baidu = CoordinateConverter::forProvider($lng, $lat, 'baidu');
        $this->assertNotSame($lng, $baidu['lng']);

        foreach (['tencent', 'amap'] as $provider) {
            $point = CoordinateConverter::forProvider($lng, $lat, $provider);
            $this->assertSame($lng, $point['lng']);
            $this->assertSame($lat, $point['lat']);
        }
    }

    public function test_支持从WGS84或BD09源坐标系转换(): void
    {
        [$lng, $lat] = [116.397428, 39.90923];
        $bd = CoordinateConverter::gcj02ToBd09($lng, $lat);
        $fromBd = CoordinateConverter::forProvider($bd['lng'], $bd['lat'], 'tencent', 'bd09');

        $this->assertLessThan(0.000001, abs($lng - $fromBd['lng']));
        $this->assertLessThan(0.000001, abs($lat - $fromBd['lat']));
    }

    public function test_非法经纬度被拒绝(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CoordinateConverter::assertValid(200.0, 39.9);
    }

    public function test_非法坐标系标识被拒绝(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CoordinateConverter::forProvider(116.397428, 39.90923, 'google');
    }
}
