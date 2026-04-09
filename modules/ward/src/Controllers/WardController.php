<?php

namespace Vietiso\Modules\Ward\Controllers;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Delete;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Ward\DTOs\WardDTO;
use Vietiso\Modules\Ward\Models\Ward;

#[Group(
    prefix: 'api/wards',
    middlewares: [AuthMiddleware::class]
)]
class WardController
{
    #[Post(
        uri: '/list-option',
        description: 'Lấy danh sách xã/phường',
    )]
    public function listOption(Request $request)
    {
        $langId = $request->input('lang_id', 'vi');
        $proviceCode = (int)$request->input('provice_code', 0);
        $orderField = $request->input('order_field', 'id');
        $orderBy = $request->input('order_by', 'asc');

        $query = Ward::select('code as value', 'name as label')
            ->where('lang_id', $langId);

        if (!empty($proviceCode)) {
            $query->where('provice_code', $proviceCode);
        }

        $wards = $query->orderBy($orderField, $orderBy)->get();

        return Response::json([
            'message' => 'Get ward successful.',
            'data' => $wards
        ]);
    }
}
