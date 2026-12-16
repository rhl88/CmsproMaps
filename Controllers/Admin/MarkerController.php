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

        // 添加人：关联前台用户表，填充昵称 / 用户名；无归属用户的为后台添加
        $items = collect($paginator->items());
        $userIds = $items->pluck('user_id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
        $users = $userIds->isEmpty()
            ? collect()
            : \App\Models\User::whereIn('id', $userIds)->get(['id', 'username', 'nickname'])->keyBy('id');
        $data = $items->map(function (MapMarker $marker) use ($users) {
            $row = $marker->toArray();
            $userId = (int) ($marker->user_id ?? 0);
            if ($userId > 0) {
                $user = $users->get($userId);
                $name = $user ? trim((string) ($user->nickname ?: $user->username)) : ('用户#' . $userId);
                $row['creator_type'] = 'user';
                $row['creator_name'] = '前台：' . ($name !== '' ? $name : ('用户#' . $userId));
            } else {
                $row['creator_type'] = 'admin';
                $row['creator_name'] = '后台添加';
            }

            return $row;
        })->values()->all();

        return response()->json([
            'code'  => 0,
            'msg'   => '',
            'count' => $paginator->total(),
            'data'  => $data,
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
     * 表单图标 / 颜色下拉选项（与用户端共用 MarkerService::formOptions）。
     */
    private function markerSelectOptions(?MapMarker $marker = null): array
    {
        return $this->markers->formOptions($marker);
    }

    /**
     * 表单分类下拉选项：启用分类 + 当前标注所属分类。
     */
    private function categoryOptions(?MapMarker $marker = null): array
    {
        return $this->categories->optionsWithCurrent(
            $marker ? (int) ($marker->category_id ?? 0) : 0,
            $marker ? (string) ($marker->category ?? '') : ''
        );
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
