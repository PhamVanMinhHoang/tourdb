<?php

namespace Vietiso\Modules\Accommodation\Controllers;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Modules\Accommodation\Models\AccommodationType;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;

#[Group(
    prefix: 'api/accommodation_type',
    middlewares: [AuthMiddleware::class]
)]
class AccommodationTypeController
{
    #[Get(
        uri: '/',
        description: 'Lấy danh loại lưu trú.',
    )]
    public function index()
    {
        $data = DB::query()->table('accommodation_types')->get();

        return Response::json([
            'data' => $data,
            'message' => 'List of accommodation type retrieved successfully.'
        ]);
    }

}