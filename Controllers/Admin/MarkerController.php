<?php

namespace App\Apps\CmsproMaps\Controllers\Admin;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Services\CategoryService;
use App\Apps\CmsproMaps\Services\MapService;
use App\Apps\CmsproMaps\Services\MarkerService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

/** 后台 · 位置标注管理（页面 + JSON 接口）。 */
class MarkerController extends Controller
{
    /** 标注图标预设：值与前端 ICON_SHAPES 保持一致。 */
    private const ICON_OPTIONS = [
        'default' => '水滴（默认）',
        'circle'  => '圆形',
        'square'  => '方形',
        'diamond' => '菱形',
        'star'    => '星形',
    ];

    /** 标注颜色预设：仅使用应用语义色板与历史默认色。 */
    private const COLOR_OPTIONS = [
        '#1e9fff' => '蓝色',
        '#16b777' => '绿色',
        '#ff5722' => '橙红',
        '#ffb800' => '金黄',
        '#5f5f5f' => '灰色',
        '#2d7ff9' => '经典蓝',
    ];

    public function __construct(
        private MarkerService $markers,
        private MapService $map,
        private CategoryService $categories
    ) {
    }

    public function index()
    {
        if ($denied = $this->deny('cmspro.maps.marker.view')) {
            return $denied;
        }

        return view('cmspro.maps::Admin.markers.index', [
            'categories' => $this->categories->options(),
        ]);
    }

    /** 地图预览页：按当前厂商渲染全部启用点位。 */
    public function preview()
    {
        if ($denied = $this->deny('cmspro.maps.marker.view')) {
            return $denied;
        }

        return view('cmspro.maps::Admin.markers.preview', [
            'config' => $this->map->renderConfig(['height' => '100%']),
        ]);
    }

    public function create()
    {
        if ($denied = $this->deny('cmspro.maps.marker.create')) {
            return $denied;
        }

        return view('cmspro.maps::Admin.markers.form', array_merge([
            'id'                 => 0,
            'mapConfig'          => $this->map->renderConfig(['height' => '280px', 'markers' => []]),
            'categories'         => $this->categoryOptions(),
            'selectedCategoryId' => 0,
        ], $this->markerSelectOptions()));
    }

    public function edit($id)
    {
        if ($denied = $this->deny('cmspro.maps.marker.update')) {
            return $denied;
        }

        $marker = MapMarker::find($id);
        if (! $marker) {
            abort(404, '标注不存在');
        }

        return view('cmspro.maps::Admin.markers.form', array_merge([
            'id'                 => $marker->id,
            'mapConfig'          => $this->map->renderConfig(['height' => '280px', 'markers' => []]),
            'categories'         => $this->categoryOptions($marker),
            'selectedCategoryId' => (int) ($marker->category_id ?? 0),
        ], $this->markerSelectOptions($marker)));
    }

    /** Layui 表格数据接口：顶层 code / msg / count / data。 */
    public function list(Request $request)
    {
        if ($denied = $this->deny('cmspro.maps.marker.view', true)) {
            return $denied;
        }

        // 框架级约定：分页参数统一读 per_page，与列表页 limitName 对齐
        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $filters = [
            'page'     => (int) $request->input('page', 1),
            'keyword'  => trim((string) $request->input('keyword', '')),
            'category' => trim((string) $request->input('category', '')),
            'status'   => $request->input('status', ''),
        ];
        $paginator = $this->markers->paginate($filters, $perPage);

        return response()->json([
            'code'  => 0,
            'msg'   => '',
            'count' => $paginator->total(),
            'data'  => $paginator->items(),
        ]);
    }

    public function show($id)
    {
        if ($denied = $this->deny('cmspro.maps.marker.view', true)) {
            return $denied;
        }

        $marker = MapMarker::find($id);
        if (! $marker) {
            return response()->json(ApiResponse::error(40401, '标注不存在'));
        }

        return response()->json(ApiResponse::success($marker));
    }

    public function store(Request $request)
    {
        if (! $this->hasPermission('cmspro.maps.marker.create')) {
            return response()->json(ApiResponse::error(40301, '无权新增标注'));
        }

        $data = $request->all();
        $error = $this->markers->validate($data);
        if ($error !== null) {
            return response()->json(ApiResponse::error(40001, $error));
        }

        $marker = $this->markers->create($data);

        return response()->json(ApiResponse::success(['id' => $marker->id], '新增成功'));
    }

    public function update(Request $request, $id)
    {
        if (! $this->hasPermission('cmspro.maps.marker.update')) {
            return response()->json(ApiResponse::error(40301, '无权编辑标注'));
        }

        $marker = MapMarker::find($id);
        if (! $marker) {
            return response()->json(ApiResponse::error(40401, '标注不存在'));
        }

        $data = $request->all();
        $error = $this->markers->validate($data, $marker);
        if ($error !== null) {
            return response()->json(ApiResponse::error(40001, $error));
        }

        $this->markers->update($marker, $data);

        return response()->json(ApiResponse::success(['id' => $marker->id], '保存成功'));
    }

    public function destroy($id)
    {
        if (! $this->hasPermission('cmspro.maps.marker.delete')) {
            return response()->json(ApiResponse::error(40301, '无权删除标注'));
        }

        $marker = MapMarker::find($id);
        if (! $marker) {
            return response()->json(ApiResponse::error(40401, '标注不存在'));
        }

        $this->markers->delete($marker);

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function batchDelete(Request $request)
    {
        if (! $this->hasPermission('cmspro.maps.marker.delete')) {
            return response()->json(ApiResponse::error(40301, '无权删除标注'));
        }

        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        MapMarker::whereIn('id', $ids)->delete();

        return response()->json(ApiResponse::success(['count' => count($ids)], '删除成功'));
    }

    /**
     * 表单图标 / 颜色下拉选项。
     *
     * 历史版本允许自由文本，改造后若当前值不在预设中则追加「自定义」选项，
     * 避免编辑旧标注时下拉无匹配项、保存被静默改写。
     */
    private function markerSelectOptions(?MapMarker $marker = null): array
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
     * 表单分类下拉选项：启用分类 + 当前标注所属分类。
     *
     * 分类被停用后仍在编辑页保留，避免打开旧标注时下拉无匹配项、保存时误清空分类。
     */
    private function categoryOptions(?MapMarker $marker = null): array
    {
        $options = $this->categories->options();
        $categoryId = $marker ? (int) ($marker->category_id ?? 0) : 0;
        if ($categoryId <= 0) {
            return $options;
        }

        foreach ($options as $option) {
            if ((int) $option['id'] === $categoryId) {
                return $options;
            }
        }

        $name = trim((string) ($marker->category ?? ''));
        $options[] = [
            'id'   => $categoryId,
            'name' => ($name === '' ? '分类#' . $categoryId : $name) . '（已停用）',
        ];

        return $options;
    }

    /** 无权限时返回 403（API 返回统一 JSON 错误码），有权限返回 null。 */
    private function deny(string $code, bool $json = false)
    {
        if ($this->hasPermission($code)) {
            return null;
        }

        return $json
            ? response()->json(ApiResponse::error(40301, '无权访问地图标注'))
            : response('无权访问地图标注', 403);
    }

    private function hasPermission(string $code): bool
    {
        $user = auth('admin')->user();
        if ($user === null) {
            return false;
        }
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return (bool) $user->hasPermission($code);
    }
}
