<?php

namespace App\Apps\CmsproMaps\Services;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Services\HookManager;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * 标注业务服务（应用内与扩展应用共用的数据入口）。
 *
 * Controller / 钩子 / 其他应用均可能调用，故 Service 层自带验证兜底，
 * 避免未校验数据直达数据库触发 500。
 *
 * 分类以 category_id 关联 MapCategory，category 列保留名称快照；
 * 筛选参数同时兼容分类 ID 与分类名称，保证既有前台接口不被破坏。
 */
class MarkerService
{
    private const STRING_FIELDS = [
        'title', 'address', 'contact', 'phone', 'image',
        'summary', 'link_url', 'icon', 'color', 'extra', 'source_app', 'source_key',
    ];

    /** 标注图标预设：值与前端 ICON_SHAPES 保持一致。 */
    public const ICON_OPTIONS = [
        'default' => '水滴（默认）',
        'circle'  => '圆形',
        'square'  => '方形',
        'diamond' => '菱形',
        'star'    => '星形',
    ];

    /** 标注颜色预设：仅使用应用语义色板与历史默认色。 */
    public const COLOR_OPTIONS = [
        '#1e9fff' => '蓝色',
        '#16b777' => '绿色',
        '#ff5722' => '橙红',
        '#ffb800' => '金黄',
        '#5f5f5f' => '灰色',
        '#2d7ff9' => '经典蓝',
    ];

    public function __construct(
        private HookManager $hooks,
        private CategoryService $categories
    ) {
    }

    /** 后台分页列表。 */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->query($filters, false)
            ->orderByDesc('sort')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    /** 前台 / 嵌入页取启用点位。 */
    public function findEnabled(array $filters = []): Collection
    {
        return $this->query($filters, true)
            ->orderByDesc('sort')
            ->orderByDesc('id')
            ->limit(max(1, min(1000, (int) ($filters['limit'] ?? 500))))
            ->get();
    }

    /** 新增标注并触发扩展 Action 钩子。 */
    public function create(array $data): MapMarker
    {
        $this->assertValid($data);
        $marker = MapMarker::create($this->normalize($data));
        $this->hooks->doAction('cmspro.maps.marker.saved', $marker, 'create');

        return $marker;
    }

    /** 局部更新标注并触发扩展 Action 钩子。 */
    public function update(MapMarker $marker, array $data): MapMarker
    {
        $this->assertValid($data, $marker);
        $marker->update($this->normalize($data, $marker));
        $this->hooks->doAction('cmspro.maps.marker.saved', $marker, 'update');

        return $marker;
    }

    public function delete(MapMarker $marker): void
    {
        $marker->delete();
    }

    /**
     * 表单图标 / 颜色下拉选项（后台与用户端共用）。
     *
     * 历史版本允许自由文本，改造后若当前值不在预设中则追加「自定义」选项，
     * 避免编辑旧标注时下拉无匹配项、保存被静默改写。
     */
    public function formOptions(?MapMarker $marker = null): array
    {
        $icon = (string) ($marker?->icon ?? '');
        $color = (string) ($marker?->color ?? '');

        return [
            'iconOptions'   => $this->buildSelectOptions(self::ICON_OPTIONS, $icon ?: 'default', '自定义图标'),
            'colorOptions'  => $this->buildSelectOptions(self::COLOR_OPTIONS, $color ?: '#1e9fff', '自定义颜色'),
            'selectedIcon'  => $icon ?: 'default',
            'selectedColor' => $color ?: '#1e9fff',
        ];
    }

    private function buildSelectOptions(array $preset, string $current, string $customLabel): array
    {
        $options = [];
        foreach ($preset as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }
        if (! array_key_exists($current, $preset)) {
            $options[] = ['value' => $current, 'label' => $customLabel . '（' . $current . '）'];
        }

        return $options;
    }

    /**
     * 数据验证：返回面向用户的错误文案，无错误返回 null。
     * 局部更新时只校验请求中出现的必填字段。
     */
    public function validate(array $data, ?MapMarker $existing = null): ?string
    {
        $isUpdate = $existing !== null;

        if (! $isUpdate || array_key_exists('title', $data)) {
            if (trim((string) ($data['title'] ?? '')) === '') {
                return '标注名称不能为空';
            }
        }

        foreach (['lng' => '经度', 'lat' => '纬度'] as $field => $label) {
            if (! $isUpdate || array_key_exists($field, $data)) {
                $value = $data[$field] ?? null;
                if ($value === null || $value === '' || ! is_numeric($value)) {
                    return $label . '必须为有效数字';
                }
                $limit = $field === 'lng' ? 180.0 : 90.0;
                if ((float) $value < -$limit || (float) $value > $limit) {
                    return $label . '超出有效范围';
                }
            }
        }

        if (array_key_exists('status', $data) && ! in_array((int) $data['status'], [0, 1], true)) {
            return '状态值无效';
        }

        if (array_key_exists('category_id', $data) && (int) ($data['category_id'] ?? 0) > 0
            && $this->categories->nameOf((int) $data['category_id']) === '') {
            return '所选分类不存在';
        }

        $link = trim((string) ($data['link_url'] ?? ''));
        if ($link !== '' && ! preg_match('#^https?://#i', $link)) {
            return '跳转链接必须以 http:// 或 https:// 开头';
        }

        return null;
    }

    /** 空值规范化：字符串列回落空串、数值列留空时 unset 走数据库默认值。 */
    public function normalize(array $data, ?MapMarker $existing = null): array
    {
        $out = [];

        foreach (self::STRING_FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $out[$field] = trim((string) ($data[$field] ?? ''));
            }
        }

        // 分类：新表单提交 category_id；兼容扩展应用只传 category 名称的既有写法
        if (array_key_exists('category_id', $data)) {
            $id = (int) ($data['category_id'] ?? 0);
            $out['category_id'] = $id > 0 ? $id : null;
            $out['category'] = $id > 0 ? $this->categories->nameOf($id) : '';
        } elseif (array_key_exists('category', $data)) {
            $name = trim((string) ($data['category'] ?? ''));
            $out['category'] = $name;
            $out['category_id'] = $name === '' ? null : $this->categories->idOfName($name);
        }

        foreach (['lng', 'lat'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== '' && $data[$field] !== null) {
                $out[$field] = (float) $data[$field];
            }
        }

        foreach (['status', 'sort', 'user_id'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== '' && $data[$field] !== null) {
                $out[$field] = (int) $data[$field];
            }
        }

        return $out;
    }

    /** 统一的查询构造（后台全量 / 前台仅启用）。 */
    private function query(array $filters, bool $enabledOnly)
    {
        $query = MapMarker::query();
        if ($enabledOnly) {
            $query->enabled();
        }

        if (! empty($filters['ids']) && is_array($filters['ids'])) {
            $query->whereIn('id', array_map('intval', $filters['ids']));
        }
        if (($filters['category'] ?? '') !== '') {
            $value = (string) $filters['category'];
            $categoryId = $this->categories->resolveFilterId($value);
            // 优先按关联 ID 精确筛选；历史孤立名称回退名称快照，保证旧接口不破
            if ($categoryId !== null) {
                $query->where('category_id', $categoryId);
            } else {
                $query->ofCategory($value);
            }
        }
        if (($filters['source_app'] ?? '') !== '') {
            $query->ofSource((string) $filters['source_app'], (string) ($filters['source_key'] ?? ''));
        }
        if (($filters['user_id'] ?? 0) > 0) {
            $query->ofUser((int) $filters['user_id']);
        }
        if (($filters['keyword'] ?? '') !== '') {
            $query->where('title', 'like', '%' . $filters['keyword'] . '%');
        }
        $status = $filters['status'] ?? '';
        if ($status !== '' && $status !== null) {
            $query->where('status', (int) $status);
        }

        return $query;
    }

    /** Service 层兜底：任何入口都不允许未校验数据入库。 */
    private function assertValid(array $data, ?MapMarker $existing = null): void
    {
        $error = $this->validate($data, $existing);
        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }
    }
}
