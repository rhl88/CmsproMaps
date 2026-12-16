<?php

namespace App\Apps\CmsproMaps\Services;

use App\Apps\CmsproMaps\Models\MapCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * 标注分类服务。
 *
 * 标注表以 category_id 关联分类，同时保留 category 名称快照，
 * 使既有按名称筛选的前台接口保持兼容；改名时同步刷新快照。
 */
class CategoryService
{
    /** 下拉选项：仅启用分类，按排序值倒序。 */
    public function options(): array
    {
        return MapCategory::query()
            ->where('status', 1)
            ->orderByDesc('sort')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(fn (MapCategory $category) => [
                'id'   => (int) $category->id,
                'name' => (string) $category->name,
            ])
            ->all();
    }

    /**
     * 表单分类下拉选项：启用分类 + 当前标注所属分类。
     *
     * 分类被停用后仍在编辑页保留，避免打开旧标注时下拉无匹配项、保存时误清空分类。
     */
    public function optionsWithCurrent(int $currentId = 0, string $currentName = ''): array
    {
        $options = $this->options();
        if ($currentId <= 0) {
            return $options;
        }

        foreach ($options as $option) {
            if ((int) $option['id'] === $currentId) {
                return $options;
            }
        }

        $name = trim($currentName);
        $options[] = [
            'id'   => $currentId,
            'name' => ($name === '' ? '分类#' . $currentId : $name) . '（已停用）',
        ];

        return $options;
    }

    /** 后台管理列表，附带引用标注数。 */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = MapCategory::query()->withCount('markers');

        if (($filters['keyword'] ?? '') !== '') {
            $query->where('name', 'like', '%' . $filters['keyword'] . '%');
        }

        return $query->orderByDesc('sort')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', (int) ($filters['page'] ?? 1));
    }

    public function find(int $id): ?MapCategory
    {
        return MapCategory::find($id);
    }

    public function create(array $data): MapCategory
    {
        $name = $this->assertName((string) ($data['name'] ?? ''));
        $this->assertUnique($name);

        return MapCategory::create([
            'name'   => $name,
            'sort'   => (int) ($data['sort'] ?? 0),
            'status' => $this->normalizeStatus($data['status'] ?? 1),
        ]);
    }

    /** 改名时同步刷新标注名称快照，保证展示与筛选一致。 */
    public function update(MapCategory $category, array $data): MapCategory
    {
        $name = $this->assertName((string) ($data['name'] ?? ''));
        $this->assertUnique($name, (int) $category->id);
        $oldName = (string) $category->name;

        DB::transaction(function () use ($category, $data, $name, $oldName): void {
            $category->update([
                'name'   => $name,
                'sort'   => array_key_exists('sort', $data) ? (int) $data['sort'] : (int) $category->sort,
                'status' => array_key_exists('status', $data)
                    ? $this->normalizeStatus($data['status'])
                    : (int) $category->status,
            ]);

            if ($oldName !== $name) {
                DB::table('app_cmspro_maps_markers')
                    ->where('category_id', $category->id)
                    ->update(['category' => $name]);
            }
        });

        return $category->refresh();
    }

    /** 仍被标注引用时拒绝删除，避免产生悬空关联。 */
    public function delete(MapCategory $category): void
    {
        $used = $category->markers()->count();
        if ($used > 0) {
            throw new InvalidArgumentException('该分类下还有 ' . $used . ' 个标注，请先调整标注分类');
        }

        $category->delete();
    }

    /**
     * 存量数据导入：把历史 category 名称建成分类并回填 category_id。
     *
     * 幂等，可重复执行；超长历史值跳过，避免写入 50 字符限制列时报错。
     */
    public function importLegacyCategories(): int
    {
        $names = DB::table('app_cmspro_maps_markers')
            ->whereNotNull('category')
            ->where('category', '<>', '')
            ->whereNull('category_id')
            ->distinct()
            ->pluck('category')
            ->all();

        $imported = 0;
        foreach ($names as $rawName) {
            $name = (string) $rawName;
            if (mb_strlen($name) > 50) {
                continue;
            }

            $category = MapCategory::firstOrCreate(
                ['name' => $name],
                ['sort' => 0, 'status' => 1]
            );
            if ($category->wasRecentlyCreated) {
                $imported++;
            }

            DB::table('app_cmspro_maps_markers')
                ->where('category', $name)
                ->whereNull('category_id')
                ->update(['category_id' => $category->id]);
        }

        return $imported;
    }

    /** 分类 ID → 名称（写标注快照时用）。 */
    public function nameOf(int $id): string
    {
        return $id > 0
            ? (string) (MapCategory::where('id', $id)->value('name') ?? '')
            : '';
    }

    /** 分类名称 → ID（兼容只传名称的旧调用方）。 */
    public function idOfName(string $name): ?int
    {
        $id = MapCategory::where('name', $name)->value('id');

        return $id === null ? null : (int) $id;
    }

    /** 筛选参数兼容：既接受分类 ID，也接受分类名称；无法解析时返回 null 走名称快照回退。 */
    public function resolveFilterId(string $value): ?int
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            $id = (int) $value;
            return MapCategory::where('id', $id)->exists() ? $id : null;
        }

        return $this->idOfName($value);
    }

    private function assertName(string $value): string
    {
        $name = trim($value);
        if ($name === '') {
            throw new InvalidArgumentException('分类名称不能为空');
        }
        if (mb_strlen($name) > 50) {
            throw new InvalidArgumentException('分类名称不能超过 50 个字符');
        }

        return $name;
    }

    private function assertUnique(string $name, int $exceptId = 0): void
    {
        $query = MapCategory::where('name', $name);
        if ($exceptId > 0) {
            $query->where('id', '<>', $exceptId);
        }
        if ($query->exists()) {
            throw new InvalidArgumentException('分类名称已存在');
        }
    }

    private function normalizeStatus(mixed $value): int
    {
        return in_array((int) $value, [0, 1], true) ? (int) $value : 1;
    }
}
