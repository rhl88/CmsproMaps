<?php

namespace App\Apps\CmsproMaps\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** 地图应用 · 标注分类模型。 */
class MapCategory extends Model
{
    protected $table = 'app_cmspro_maps_categories';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['name', 'sort', 'status'];

    protected $casts = [
        'sort'        => 'integer',
        'status'      => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /** 统一 API / 页面输出为 Y-m-d H:i:s，禁止 ISO 8601。 */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    /** 该分类下的标注，用于引用计数与删除拦截。 */
    public function markers(): HasMany
    {
        return $this->hasMany(MapMarker::class, 'category_id');
    }
}
