<?php

namespace Vietiso\Modules\Ticket\Controllers;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Delete;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Ticket\DTOs\TicketObjectDTO;
use Vietiso\Modules\Ticket\Models\TicketObject;

#[Group(
    prefix: 'api/ticket-objects',
    middlewares: [AuthMiddleware::class]
)]
class TicketObjectController
{
    #[Post(
        uri: '/store',
        description: 'Thêm mới đối tượng vé',
    )]
    public function store(Request $request, TicketObjectDTO $ticketObjectDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';

        $success = DB::transaction(function () use ($ticketObjectDTO, $lang_id) {
            $ticketObjectDTO->lang_id = $lang_id;

            // Nếu là mặc định
            if ($ticketObjectDTO->is_default == true) {
                // Cập nhật tất cả bản ghi hiện tại về 0
                TicketObject::where('ticket_id', $ticketObjectDTO->ticket_id)
                    ->where('lang_id', $lang_id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $ticketObject = TicketObject::create([
                ...$ticketObjectDTO,
            ]);
            return $ticketObject;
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
        uri: '/list',
        description: 'Danh sách đối tượng vé',
    )]
    public function list(Request $request)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $keyword = $request->input('keyword', '');
        $page = $request->input('page', 1);
        $per_page = $request->input('per_page', 10);
        $orderField = $request->input('order_field', 'order_no');
        $orderBy = $request->input('order_by', 'desc');

        $result = TicketObject::whereNull('deleted_at')
            ->where("lang_id", $lang_id);

        if (!empty($keyword)) {
            $result->where('title', "%$keyword%", 'like');
        }

        $result = $result->orderBy($orderField, $orderBy)->paginate($per_page, $page);

        return Response::json([
            'message' => 'Danh sách đối tượng vé',
            'data' => $result
        ], 200);
    }

    #[Post(
        uri: '/info/{ticketObject:\d+}',
        description: 'Thông tin đối tượng vé',
    )]
    public function info(TicketObject $ticketObject)
    {
        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => $ticketObject
        ], 200);
    }

    #[Post(
        uri: '/update/{ticketObject:\d+}',
        description: 'cập nhật đối tượng vé',
    )]
    public function update(Request $request, TicketObject $ticketObject, TicketObjectDTO $ticketObjectDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';

        $success = DB::transaction(function () use ($ticketObject, $ticketObjectDTO, $lang_id) {
            $ticketObjectDTO->lang_id = $lang_id;

            // Nếu là mặc định
            if ($ticketObjectDTO->is_default == true) {
                // Cập nhật tất cả bản ghi hiện tại về 0
                TicketObject::where('ticket_id', $ticketObjectDTO->ticket_id)
                    ->where('lang_id', $lang_id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $ticketObject->update($ticketObjectDTO);
            return $ticketObject;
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
        uri: '/sort',
        description: 'Sắp xếp đối tượng vé',
    )]
    public function sort(Request $request)
    {
        $ids = $request->ids;

        if (!empty($ids) && is_array($ids)) {
            if (TicketObject::sortByIds($ids)) {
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
        description: 'Xóa đối tượng vé',
    )]
    public function delete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (!is_array($ids) || empty($ids)) {
            return Response::json([
                'message' => 'Danh sách ID không hợp lệ',
            ], 400);
        }
        $count = TicketObject::whereIn('id', $ids)->update([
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
