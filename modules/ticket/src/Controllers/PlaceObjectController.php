<?php

namespace Vietiso\Modules\Ticket\Controllers;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Core\Http\File\UploadedFile;
use Vietiso\Core\Support\Str;
use Vietiso\Modules\Ticket\Models\Place;
use Vietiso\Modules\Ticket\DTOs\PlaceObjectDTO;
use Vietiso\Modules\Ticket\Models\PlaceObject;

#[Group(
    prefix: 'api/place-objects',
    middlewares: [AuthMiddleware::class]
)]
class PlaceObjectController
{
    #[Post(
        uri: '/store',
        description: 'Thêm mới đối tượng của điểm bán vé',
    )]
    public function store(Request $request, PlaceObjectDTO $placeObjectDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';

        $success = DB::transaction(function () use ($placeObjectDTO, $lang_id) {
            $placeObjectDTO->lang_id = $lang_id;

            // Nếu là mặc định
            if ($placeObjectDTO->is_default == true) {
                // Cập nhật tất cả bản ghi hiện tại về 0
                PlaceObject::where('place_id', $placeObjectDTO->place_id)
                    ->where('lang_id', $lang_id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $placeObject = PlaceObject::create([
                ...$placeObjectDTO,
            ]);
            return $placeObject;
        });

        if ($success) {
            return Response::json([
                'message' => 'Tạo thành công',
                'data' => $success
            ], 201);
        }

        return Response::json([
            'message' => 'Có lỗi đã xảy ra',
        ], 500);
    }

    #[Post(
        uri: '/info/{placeObject:\d+}',
        description: 'Sửa đối tượng của điểm bán vé',
    )]
    public function info(PlaceObject $placeObject)
    {
        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => $placeObject
        ], 200);
    }

    #[Post(
        uri: '/update/{placeObject:\d+}',
        description: 'Cập nhật đối tượng của điểm bán vé',
    )]
    public function update(Request $request, PlaceObject $placeObject, PlaceObjectDTO $placeObjectDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';

        $success = DB::transaction(function () use ($placeObject, $placeObjectDTO, $lang_id) {
            $placeObjectDTO->lang_id = $lang_id;

            // Nếu là mặc định
            if ($placeObjectDTO->is_default == true) {
                // Cập nhật tất cả bản ghi hiện tại về 0
                PlaceObject::where('place_id', $placeObjectDTO->place_id)
                    ->where('lang_id', $lang_id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $placeObject->update($placeObjectDTO);
            return $placeObject;
        });

        if ($success) {
            return Response::json([
                'message' => 'Cập nhật thành công',
                'data' => $success
            ], 200);
        }

        return Response::json([
            'message' => 'Cập nhật thất bại',
        ], 500);
    }

    #[Post(
        uri: '/list',
        description: 'Danh sách đối tượng của điểm bán vé',
    )]
    public function list(Request $request)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $place_id = $request->input('place_id');
        $keyword = $request->input('keyword', '');
        $page = $request->input('page', 1);
        $per_page = $request->input('per_page', 10);
        $orderField = $request->input('order_field', 'order_no');
        $orderBy = $request->input('order_by', 'desc');

        $place = PlaceObject::whereNull('deleted_at')
            ->where("lang_id", $lang_id);

        if (!empty($place_id)) {
            $place->where('place_id', $place_id);
        }

        if (!empty($keyword)) {
            $place->where('title', "%$keyword%", 'like');
        }

        $place = $place->orderBy($orderField, $orderBy)->paginate($per_page, $page);

        return Response::json([
            'message' => 'Danh sách đối tượng của điểm bán vé',
            'data' => $place
        ], 200);
    }

    #[Post(
        uri: '/sort',
        description: 'Sắp xếp đối tượng của điểm bán vé',
    )]
    public function sort(Request $request)
    {
        $ids = $request->ids;

        if (!empty($ids) && is_array($ids)) {
            if (PlaceObject::sortByIds($ids)) {
                return Response::json([
                    'message' => 'Cập nhật vị trí thành công'
                ]);
            }
        }

        return Response::json([
            'message' => 'Cập nhật vị trí thất bại'
        ], 500);
    }

    #[Post(
        uri: '/delete',
        description: 'Xóa đối tượng của điểm bán vé',
    )]
    public function delete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (!is_array($ids) || empty($ids)) {
            return Response::json([
                'message' => 'Danh sách ID không hợp lệ',
            ], 400);
        }
        $count = PlaceObject::whereIn('id', $ids)->update([
            'deleted_at' => date('Y-m-d H:i:s')
        ]);
        if ($count > 0) {
            return Response::json([
                'message' => 'Xóa thành công ' . $count . ' mục',
            ], 200);
        }
        return Response::json([
            'message' => 'Không có mục nào được xóa',
        ], 404);
    }
}
