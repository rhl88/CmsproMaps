<?php

namespace App\Apps\CmsproMaps\Controllers\Admin;

use App\Apps\CmsproMaps\Models\MapCategory;
use App\Apps\CmsproMaps\Services\CategoryService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * 后台 · 标注分类管理
 *
 * 权限复用 cmspro.maps.marker.* 四个既有权限，不新增 manifest 声明。
 */
class CategoryController extends Controller
{
    public function __construct(private CategoryService $categories)
    {
    }

    /** 分类管理弹窗页面（iframe 加载）。 */
    public function index()
    {
        if ($denied = $this->deny('cmspro.maps.marker.view')) {
            return $denied;
        }

        return view('cmspro.maps::Admin.categories.index');
    }

    /** Layui 列表数据：顶层 code / msg / count / data。 */
    public function list(Request $request)
    {
        if ($denied = $this->deny('cmspro.maps.marker.view', true)) {
            return $denied;
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $paginator = $this->categories->paginate([
            'page'    => (int) $request->input('page', 1),
            'keyword' => trim((string) $request->input('keyword', '')),
        ], $perPage);

        $data = array_map(function (MapCategory $category) {
            $row = $category->toArray();
            $row['marker_count'] = (int) ($row['markers_count'] ?? 0);
            unset($row['markers_count']);

            return $row;
        }, $paginator->items());

        return response()->json([
            'code'  => 0,
            'msg'   => '',
            'count' => $paginator->total(),
            'data'  => $data,
        ]);
    }

    /** 下拉选项（搜索条件与标注表单共用）。 */
    public function options()
    {
        if ($denied = $this->deny('cmspro.maps.marker.view', true)) {
            return $denied;
        }

        return response()->json(ApiResponse::success($this->categories->options()));
    }

    public function store(Request $request)
    {
        if ($denied = $this->deny('cmspro.maps.marker.create', true)) {
            return $denied;
        }

        try {
            $category = $this->categories->create($request->only(['name', 'sort', 'status']));

            return response()->json(ApiResponse::success(['id' => $category->id], '新增成功'));
        } catch (InvalidArgumentException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function update(Request $request, $id)
    {
        if ($denied = $this->deny('cmspro.maps.marker.update', true)) {
            return $denied;
        }

        $category = $this->categories->find((int) $id);
        if (! $category) {
            return response()->json(ApiResponse::error(40401, '分类不存在'));
        }

        try {
            $this->categories->update($category, $request->only(['name', 'sort', 'status']));

            return response()->json(ApiResponse::success(null, '保存成功'));
        } catch (InvalidArgumentException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function destroy($id)
    {
        if ($denied = $this->deny('cmspro.maps.marker.delete', true)) {
            return $denied;
        }

        $category = $this->categories->find((int) $id);
        if (! $category) {
            return response()->json(ApiResponse::error(40401, '分类不存在'));
        }

        try {
            $this->categories->delete($category);

            return response()->json(ApiResponse::success(null, '删除成功'));
        } catch (InvalidArgumentException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    /** 无权限时返回 403（API 返回统一 JSON 错误码），有权限返回 null。 */
    private function deny(string $code, bool $json = false)
    {
        if ($this->hasPermission($code)) {
            return null;
        }

        return $json
            ? response()->json(ApiResponse::error(40301, '无权管理地图分类'))
            : response('无权管理地图分类', 403);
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
