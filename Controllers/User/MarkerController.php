<?php

namespace App\Apps\CmsproMaps\Controllers\User;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Services\CategoryService;
use App\Apps\CmsproMaps\Services\MapService;
use App\Apps\CmsproMaps\Services\MarkerService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

/** 用户端 · 我的点位（按 user_id 归属隔离，支持本人新增 / 编辑 / 删除）。 */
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
        return view('cmspro.maps::User.markers.index');
    }

    public function create()
    {
        return $this->formView(0, null);
    }

    public function edit($id)
    {
        $marker = $this->owned($id);
        if (! $marker) {
            abort(404, '标注不存在');
        }

        return $this->formView((int) $marker->id, $marker);
    }

    public function list(Request $request)
    {
        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $paginator = $this->markers->paginate([
            'page'    => (int) $request->input('page', 1),
            'user_id' => (int) auth('web')->id(),
            'keyword' => trim((string) $request->input('keyword', '')),
        ], $perPage);

        return response()->json([
            'code'  => 0,
            'msg'   => '',
            'count' => $paginator->total(),
            'data'  => $paginator->items(),
        ]);
    }

    /** 单条点位详情：仅本人可见，供编辑页回填。 */
    public function show($id)
    {
        $marker = $this->owned($id);
        if (! $marker) {
            return response()->json(ApiResponse::error(40401, '标注不存在或无权操作'));
        }

        return response()->json(ApiResponse::success($marker));
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $data['user_id'] = (int) auth('web')->id();

        $error = $this->markers->validate($data);
        if ($error !== null) {
            return response()->json(ApiResponse::error(40001, $error));
        }

        $marker = $this->markers->create($data);

        return response()->json(ApiResponse::success(['id' => $marker->id], '新增成功'));
    }

    public function update(Request $request, $id)
    {
        $marker = $this->owned($id);
        if (! $marker) {
            return response()->json(ApiResponse::error(40401, '标注不存在或无权操作'));
        }

        $data = $request->all();
        unset($data['user_id']); // 禁止改写归属
        $error = $this->markers->validate($data, $marker);
        if ($error !== null) {
            return response()->json(ApiResponse::error(40001, $error));
        }

        $this->markers->update($marker, $data);

        return response()->json(ApiResponse::success(['id' => $marker->id], '保存成功'));
    }

    public function destroy($id)
    {
        $marker = $this->owned($id);
        if (! $marker) {
            return response()->json(ApiResponse::error(40401, '标注不存在或无权操作'));
        }

        $this->markers->delete($marker);

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 复用后台标注表单：接口地址指向用户端 API，用户端不引入管理员权限脚本，
     * 图片仅填地址（附件上传与附件选择器属于管理端接口，普通用户无权限）。
     */
    private function formView(int $id, ?MapMarker $marker)
    {
        return view('cmspro.maps::Admin.markers.form', array_merge([
            'id'                 => $id,
            'mapConfig'          => $this->map->renderConfig(['height' => '280px', 'markers' => []]),
            'categories'         => $this->categories->optionsWithCurrent(
                $marker ? (int) ($marker->category_id ?? 0) : 0,
                $marker ? (string) ($marker->category ?? '') : ''
            ),
            'selectedCategoryId' => $marker ? (int) ($marker->category_id ?? 0) : 0,
            'formApiBase'        => '/user/cmspro/maps/api/markers',
            'formLoginUrl'       => '/user/login',
            'formTableId'        => 'user-marker-table',
            'formCancelUrl'      => '/user/cmspro/maps/markers',
            'formCanUploadImage' => false,
            'formPermissions'    => false,
            'formTitle'          => $id > 0 ? '编辑点位' : '新增点位',
        ], $this->markers->formOptions($marker)));
    }

    /** 仅允许操作本人点位。 */
    private function owned($id): ?MapMarker
    {
        $marker = MapMarker::find($id);
        if (! $marker || (int) $marker->user_id !== (int) auth('web')->id()) {
            return null;
        }

        return $marker;
    }
}
