<?php

namespace Vietiso\Modules\Cruise\Controllers;

use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Delete;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Cruise\Models\Cruise;
use Vietiso\Modules\Cruise\DTOs\CruiseDTO;

#[Group('api/cruises', middlewares: [AuthMiddleware::class])]
class CruiseController
{
    // ==================== EXTRA API ====================

    #[Get('/cities', description: 'Lấy danh sách thành phố homestay')]
    public function getCities(Request $request)
    {
        $langId   = $request->input('lang_id');
        $response = Http::connect($langId)->post('list_city_homestay/1');

        if ($response->successful()) {
            $res = $response->json();
            if (!empty($res['result']) && $res['result'] === 'ok') {
                return Response::json([
                    'msg'     => 'ok',
                    'message' => 'Get homestay cities successfully',
                    'data'    => $res['lstCity'] ?? []
                ]);
            }
        }

        return Response::json([
            'msg'     => 'error',
            'message' => 'Failed to get homestay cities',
            'data'    => []
        ], 400);
    }

    #[Get('/cities/{city_id}/districts', description: 'Lấy danh sách quận/huyện theo thành phố')]
    public function getDistricts(Request $request, $city_id)
    {
        $langId   = $request->input('lang_id', 1);
        $response = Http::connect($langId)->post('list_district', [
            'city_id' => $city_id
        ]);

        if ($response->successful()) {
            $res = $response->json();
            if (!empty($res['result']) && $res['result'] === 'success') {
                return Response::json([
                    'msg'     => 'ok',
                    'message' => 'Get districts successfully',
                    'data'    => $res['lstDistrict'] ?? []
                ]);
            }
        }

        return Response::json([
            'msg'     => 'error',
            'message' => 'Failed to get districts',
            'data'    => []
        ], 400);
    }


    #[Get('/social', description: 'Lấy danh sách social property')]
    public function getSocial(Request $request)
    {
        $langId   = $request->input('lang_id');
        $response = Http::connect($langId)->get('property?type=SOCIAL');
        if ($response->successful()) {
            $res = $response->json();
            if (!empty($res['result']) && $res['result'] === 'success') {
                return Response::json([
                    'msg'     => 'ok',
                    'message' => 'Get social list successfully',
                    'data'    => $res['listProperty']
                ]);
            }
        }

        return Response::json([
            'msg'     => 'error',
            'message' => 'Failed to get social list',
            'data'    => []
        ], 400);
    }

    // ==================== CRUD ====================

    #[Get('/')]
    public function index(Request $request)
    {
        $keyword = $request->input('keyword');
        $perPage = (int) $request->input('per_page', 10);
        $page    = (int) $request->input('page', 1);

        // Base query cho data
        $query = Cruise::query();

        if (!empty($keyword)) {
            $kw = "%{$keyword}%";
            $query->where(function ($q) use ($kw) {
                $q->whereRaw('title LIKE ?', [$kw])
                    ->orWhereRaw('slug LIKE ?', [$kw])
                    ->orWhereRaw('description LIKE ?', [$kw]);
            });
        }

        // Query riêng để đếm total
        $countQuery = Cruise::query();
        if (!empty($keyword)) {
            $kw = "%{$keyword}%";
            $countQuery->where(function ($q) use ($kw) {
                $q->whereRaw('title LIKE ?', [$kw])
                    ->orWhereRaw('slug LIKE ?', [$kw])
                    ->orWhereRaw('description LIKE ?', [$kw]);
            });
        }
        $total = $countQuery->count();

        // Phân trang
        if ($perPage > 0) {
            $query->offset(($page - 1) * $perPage)->limit($perPage);
        }

        $items = $query->orderBy('order_no', 'asc')->get();

        return Response::json([
            'message' => 'Danh sách Cruise',
            'data'    => $items,
            'meta'    => [
                'page'      => $page,
                'per_page'  => $perPage,
                'total'     => $total,
                'totalPage' => $perPage > 0 ? ceil($total / $perPage) : 1,
            ],
        ]);
    }



    #[Get('/{id}')]
    public function show($id)
    {
        $item = Cruise::find($id);
        if (!$item || $item->deleted_at) {
            return Response::json(['message' => 'Không tìm thấy Cruise'], 404);
        }
        return Response::json($item);
    }

    #[Post('/')]
    public function store(CruiseDTO $dto)
    {
        $data = (array) $dto;

        // generate slug nếu chưa có
        if (empty($data['slug']) && !empty($data['title'])) {
            $data['slug'] = $this->generateSlug($data['title']);
        }

        // convert object sang json (nếu có)
        if (isset($data['cover_image']) && is_array($data['cover_image'])) {
            $data['cover_image'] = json_encode($data['cover_image']);
        }
        if (isset($data['logo']) && is_array($data['logo'])) {
            $data['logo'] = json_encode($data['logo']);
        }

        // lọc chỉ field hợp lệ (fillable)
        $data = array_intersect_key($data, array_flip((new Cruise())->getFillable()));

        $data['is_active'] = 1;

        $item = Cruise::create($data);

        return Response::json($item, 201);
    }


    #[Put('/{id}')]
    public function update($id, CruiseDTO $dto)
    {
        $item = Cruise::find($id);
        if (!$item || $item->deleted_at) {
            return Response::json(['message' => 'Not found'], 404);
        }

        $data = (array) $dto;
        unset($data['id']);

        if (isset($data['title']) && $data['title'] !== $item->title && empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['title']);
        }

        // convert object sang json (nếu có)
        if (isset($data['cover_image']) && is_array($data['cover_image'])) {
            $data['cover_image'] = json_encode($data['cover_image']);
        }
        if (isset($data['logo']) && is_array($data['logo'])) {
            $data['logo'] = json_encode($data['logo']);
        }

        // lọc field hợp lệ
        $data = array_intersect_key($data, array_flip($item->getFillable()));

        $item->fill($data);
        $item->save();

        return Response::json([
            'message' => 'Cập nhật Cruise thành công',
            'data'    => $item
        ]);
    }

    #[Delete('/{id}')]
    public function destroy($id)
    {
        $item = Cruise::find($id);
        if (!$item || $item->deleted_at) {
            return Response::json(['message' => 'Không tìm thấy'], 404);
        }
        $item->deleted_at = date('Y-m-d H:i:s');
        $item->save();
        return Response::json(['message' => 'Đã xóa thành công']);
    }

    #[Post('/restore/{id}')]
    public function restore($id)
    {
        $item = Cruise::find($id);
        if (!$item) {
            return Response::json(['message' => 'Không tìm thấy'], 404);
        }
        if (!$item->deleted_at) {
            return Response::json(['message' => 'Không thể khôi phục'], 400);
        }
        $item->deleted_at = null;
        $item->save();
        return Response::json(['message' => 'Khôi phục thành công']);
    }

    #[Delete('/delete/{id}')]
    public function permanentDelete($id)
    {
        $item = Cruise::find($id);
        if (!$item) {
            return Response::json(['message' => 'Không tìm thấy'], 404);
        }
        $item->delete();
        return Response::json(['message' => 'Xóa vĩnh viễn thành công']);
    }

    #[Post('/sort')]
    public function sort(Request $request)
    {
        $items = $request->input('items');
        if (empty($items) || !is_array($items)) {
            return Response::json(['message' => 'Yêu cầu không hợp lệ'], 400);
        }

        foreach ($items as $row) {
            if (empty($row['id']) || empty($row['order_no'])) {
                continue;
            }
            $item = Cruise::find($row['id']);
            if ($item) {
                $item->order_no = $row['order_no'];
                $item->save();
            }
        }

        return Response::json(['message' => 'Sắp xếp thành công']);
    }

    // ==================== HELPER ====================

    private function generateSlug(string $title): string
    {
        return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    }
}
