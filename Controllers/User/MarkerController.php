<?php

namespace App\Apps\CmsproMaps\Controllers\User;

use App\Apps\CmsproMaps\Models\MapMarker;
use App\Apps\CmsproMaps\Services\MarkerService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

/** 用户端 · 我的点位（按 user_id 归属隔离）。 */
class MarkerController extends Controller
{
    public function __construct(private MarkerService $markers)
    {
    }

    public function index()
    {
        return view('cmspro.maps::User.markers.index');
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
