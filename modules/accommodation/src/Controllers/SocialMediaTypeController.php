<?php

namespace Vietiso\Modules\Accommodation\Controllers;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Http\JsonResponse;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;

#[Group(
    prefix: 'api/social_media_type',
    middlewares: [AuthMiddleware::class]
)]
class SocialMediaTypeController
{
    #[Get(
        uri: '/',
        description: 'Lấy danh sách loại mạng xã hội.',
    )]
    public function index(): JsonResponse
    {
        $data = DB::query()->table('social_media_types')->select('id as value', 'label')->get();

        return Response::json([
            'data' => $data,
            'message' => 'List of social media type retrieved successfully.'
        ]);
    }
}