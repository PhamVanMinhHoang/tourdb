<?php

namespace Vietiso\Modules\Gallery\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Http\File\UploadedFile;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Delete;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Gallery\DTOs\GalleryDTO;
use Vietiso\Modules\Gallery\Models\Gallery;
use Vietiso\Modules\Gallery\Services\GalleryServiceInterface;

#[Group(
    prefix: 'api/galleries',
    middlewares: [AuthMiddleware::class]
)]
class GalleryController
{
    protected GalleryServiceInterface $galleryService;

    public function __construct(GalleryServiceInterface $galleryService)
    {
        $this->galleryService = $galleryService;
    }

    #[Post(
        uri: '/store',
        description: 'Thêm mới thư viện ảnh',
    )]
    public function store(Request $request, GalleryDTO $galleryDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';

        $success = DB::transaction(function () use ($galleryDTO, $lang_id) {
            $galleryDTO->lang_id = $lang_id;

            // Xử lý upload ảnh thư viện
            if (!empty($galleryDTO->image) && $galleryDTO->image instanceof UploadedFile) {
                $imagePath = $galleryDTO->image->move('galleries');
                $galleryDTO->image = $imagePath;
            }

            $rerult = Gallery::create([
                ...$galleryDTO,
            ]);
            return $rerult;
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
        uri: '/delete',
        description: 'Xóa ảnh thư viện',
    )]
    public function delete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (!is_array($ids) || empty($ids)) {
            return Response::json([
                'message' => 'Danh sách ID không hợp lệ',
            ], 400);
        }
        $count = Gallery::whereIn('id', $ids)->update([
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

    #[Post(
        uri: '/list',
        description: 'Danh sách thư viện ảnh',
    )]
    public function list(Request $request)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $module = $request->input('module', '');
        $module_id = $request->input('module_id', 0);
        $orderField = $request->input('order_field', 'id');
        $orderBy = $request->input('order_by', 'desc');
        $limit = $request->input('limit', 0);

        $result = $this->galleryService->getGallery(
            $module,
            $module_id,
            $lang_id,
            $orderField,
            $orderBy,
            $limit
        );

        return Response::json([
            'message' => 'Danh sách thư viện ảnh',
            'data' => $result
        ], 200);
    }
}
