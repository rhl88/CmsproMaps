<?php

namespace App\Apps\CmsproMaps\Services;

use InvalidArgumentException;

/**
 * 坐标系转换
 *
 * 应用内部统一以 GCJ-02（国测局坐标）存储标注坐标：
 * - 腾讯地图 / 高德地图使用 GCJ-02，直接输出；
 * - 百度地图使用 BD-09，输出前转换。
 * 另提供 WGS-84（GPS 原始坐标）与 BD-09 作为输入源，便于外部应用接入。
 */
class CoordinateConverter
{
    private const PI = 3.1415926535897932384626;
    private const A = 6378245.0;
    private const EE = 0.00669342162296594323;

    /** 校验经纬度有效性。 */
    public static function assertValid(float $lng, float $lat): void
    {
        if (! is_finite($lng) || ! is_finite($lat)
            || $lng < -180.0 || $lng > 180.0
            || $lat < -90.0 || $lat > 90.0) {
            throw new InvalidArgumentException('经纬度超出有效范围');
        }
    }

    /** 境外坐标不做国测局偏移（标准算法判定范围）。 */
    public static function outOfChina(float $lng, float $lat): bool
    {
        return $lng < 72.004 || $lng > 137.8347 || $lat < 0.8293 || $lat > 55.8271;
    }

    /** WGS-84 → GCJ-02。 */
    public static function wgs84ToGcj02(float $lng, float $lat): array
    {
        self::assertValid($lng, $lat);
        if (self::outOfChina($lng, $lat)) {
            return ['lng' => $lng, 'lat' => $lat];
        }

        $delta = self::delta($lng, $lat);

        return ['lng' => $lng + $delta['lng'], 'lat' => $lat + $delta['lat']];
    }

    /** GCJ-02 → WGS-84（迭代反解，5 次迭代误差小于 1e-8）。 */
    public static function gcj02ToWgs84(float $lng, float $lat): array
    {
        self::assertValid($lng, $lat);
        $wgs = ['lng' => $lng, 'lat' => $lat];

        for ($i = 0; $i < 5; $i++) {
            $gcj = self::wgs84ToGcj02($wgs['lng'], $wgs['lat']);
            $wgs['lng'] -= $gcj['lng'] - $lng;
            $wgs['lat'] -= $gcj['lat'] - $lat;
        }

        return $wgs;
    }

    /** GCJ-02 → BD-09。 */
    public static function gcj02ToBd09(float $lng, float $lat): array
    {
        self::assertValid($lng, $lat);
        $z = sqrt($lng * $lng + $lat * $lat) + 0.00002 * sin($lat * self::PI * 3000.0 / 180.0);
        $theta = atan2($lat, $lng) + 0.000003 * cos($lng * self::PI * 3000.0 / 180.0);

        return [
            'lng' => $z * cos($theta) + 0.0065,
            'lat' => $z * sin($theta) + 0.006,
        ];
    }

    /** BD-09 → GCJ-02。 */
    public static function bd09ToGcj02(float $lng, float $lat): array
    {
        self::assertValid($lng, $lat);
        $x = $lng - 0.0065;
        $y = $lat - 0.006;
        $z = sqrt($x * $x + $y * $y) - 0.00002 * sin($y * self::PI * 3000.0 / 180.0);
        $theta = atan2($y, $x) - 0.000003 * cos($x * self::PI * 3000.0 / 180.0);

        return ['lng' => $z * cos($theta), 'lat' => $z * sin($theta)];
    }

    /**
     * 将任意来源坐标转换为目标厂商所需坐标系。
     *
     * @param string $from 源坐标系：gcj02 / wgs84 / bd09
     */
    public static function forProvider(float $lng, float $lat, string $provider, string $from = 'gcj02'): array
    {
        self::assertValid($lng, $lat);
        MapProvider::assertValid($provider);

        $gcj = match ($from) {
            'gcj02' => ['lng' => $lng, 'lat' => $lat],
            'wgs84' => self::wgs84ToGcj02($lng, $lat),
            'bd09'  => self::bd09ToGcj02($lng, $lat),
            default => throw new InvalidArgumentException('不支持的源坐标系：' . $from),
        };

        return $provider === MapProvider::BAIDU
            ? self::gcj02ToBd09($gcj['lng'], $gcj['lat'])
            : $gcj;
    }

    /** 国测局偏移增量。 */
    private static function delta(float $lng, float $lat): array
    {
        $dLat = self::transformLat($lng - 105.0, $lat - 35.0);
        $dLng = self::transformLng($lng - 105.0, $lat - 35.0);
        $radLat = $lat / 180.0 * self::PI;
        $magic = sin($radLat);
        $magic = 1 - self::EE * $magic * $magic;
        $sqrtMagic = sqrt($magic);

        $dLat = ($dLat * 180.0) / ((self::A * (1 - self::EE)) / ($magic * $sqrtMagic) * self::PI);
        $dLng = ($dLng * 180.0) / (self::A / $sqrtMagic * cos($radLat) * self::PI);

        return ['lng' => $dLng, 'lat' => $dLat];
    }

    private static function transformLat(float $x, float $y): float
    {
        $ret = -100.0 + 2.0 * $x + 3.0 * $y + 0.2 * $y * $y + 0.1 * $x * $y + 0.2 * sqrt(abs($x));
        $ret += (20.0 * sin(6.0 * $x * self::PI) + 20.0 * sin(2.0 * $x * self::PI)) * 2.0 / 3.0;
        $ret += (20.0 * sin($y * self::PI) + 40.0 * sin($y / 3.0 * self::PI)) * 2.0 / 3.0;
        $ret += (160.0 * sin($y / 12.0 * self::PI) + 320.0 * sin($y * self::PI / 30.0)) * 2.0 / 3.0;

        return $ret;
    }

    private static function transformLng(float $x, float $y): float
    {
        $ret = 300.0 + $x + 2.0 * $y + 0.1 * $x * $x + 0.1 * $x * $y + 0.1 * sqrt(abs($x));
        $ret += (20.0 * sin(6.0 * $x * self::PI) + 20.0 * sin(2.0 * $x * self::PI)) * 2.0 / 3.0;
        $ret += (20.0 * sin($x * self::PI) + 40.0 * sin($x / 3.0 * self::PI)) * 2.0 / 3.0;
        $ret += (150.0 * sin($x / 12.0 * self::PI) + 300.0 * sin($x / 30.0 * self::PI)) * 2.0 / 3.0;

        return $ret;
    }
}
