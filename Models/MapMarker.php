<?php

namespace App\Apps\CmsproMaps\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * 位置标注模型
 *
 * 内部统一使用 GCJ-02 坐标存储；渲染到百度底图时由 CoordinateConverter 转 BD-09。
 */
class MapMarker extends Model
{
    protected $table = 'app_cmspro_maps_markers';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'title', 'category', 'category_id', 'lng', 'lat', 'address', 'contact', 'phone',
        'image', 'summary', 'link_url', 'icon', 'color', 'extra',
        'status', 'sort', 'user_id', 'source_app', 'source_key',
    ];

    protected $casts = [
        'lng'         => 'float',
        'lat'         => 'float',
        'status'      => 'integer',
        'sort'        => 'integer',
        'user_id'     => 'integer',
        'category_id' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /** 统一 API / 页面输出为 Y-m-d H:i:s，禁止 ISO 8601。 */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }

    public function scopeOfCategory($query, string $category)
    {
        return $category === '' ? $query : $query->where('category', $category);
    }

    public function scopeOfUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeOfSource($query, string $appId, string $key = '')
    {
        $query->where('source_app', $appId);

        return $key === '' ? $query : $query->where('source_key', $key);
    }
}
