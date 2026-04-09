<?php

namespace Vietiso\Modules\Province\Controllers;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Delete;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Province\DTOs\ProvinceDTO;
use Vietiso\Modules\Province\Models\Province;

#[Group(
    prefix: 'api/provinces',
    middlewares: [AuthMiddleware::class]
)]
class ProvinceController
{
    // #[Post(
    //     uri: '/store',
    //     description: 'Thêm mới một tỉnh/thành phố',
    // )]
    // public function store(ProvinceDTO $provinceDTO)
    // {
    //     $success = DB::transaction(function () use ($provinceDTO) {
    //         foreach ($provinceDTO->provinces as $province) {
    //             Province::create([
    //                 'name'           => $province->name,
    //                 'slug'           => $province->slug,
    //                 'type'           => $province->type,
    //                 'name_with_type' => $province->name_with_type,
    //                 'code'           => $province->code,
    //                 'lang_id'        => $province->lang_id,
    //             ]);
    //         }
    //         return true;
    //     });

    //     if ($success) {
    //         return Response::json([
    //             'message' => 'Thêm thành công',
    //         ], 201);
    //     }

    //     return Response::json([
    //         'message' => 'Có lỗi đã xảy ra',
    //     ], 500);
    // }

    #[Post(
        uri: '/list-option',
        description: 'Lấy danh sách tỉnh/thành phố',
    )]
    public function listOption(Request $request)
    {
        $langId = $request->input('lang_id', 'vi');
        $countryCode = $request->input('country_code', 0);
        $orderField = $request->input('order_field', 'id');
        $orderBy = $request->input('order_by', 'asc');

        $query = Province::select('code as value', 'name as label')
            ->where('lang_id', $langId);

        if (!empty($countryCode)) {
            $query->where('country_code', $countryCode);
        }

        $provinces = $query->orderBy($orderField, $orderBy)->get();

        return Response::json([
            'message' => 'Get province successful.',
            'data' => $provinces
        ]);
    }

    #[Get(
        uri: '/{id}',
        description: 'Lấy thông tin chi tiết của tỉnh/thành phố',
    )]
    public function detail(int $id)
    {
        $province = Province::find($id);

        if (!$province) {
            return Response::json([
                'message' => 'Province not found.',
            ], 404);
        }

        return Response::json([
            'message' => 'Get province detail successful.',
            'data' => $province
        ]);
    }
}
