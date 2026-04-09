<?php

namespace Vietiso\Modules\Accommodation\Controllers;

use Vietiso\Core\Container\Scope;
use Vietiso\Core\Http\JsonResponse;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Accommodation\DTOs\StoreAccommodationDTO;
use Vietiso\Modules\Accommodation\DTOs\UpdateAccommodationDTO;
use Vietiso\Modules\Accommodation\Services\Interfaces\AccommodationServiceInterface;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;

#[Group(
    prefix: 'api/accommodations',
    middlewares: [AuthMiddleware::class]
)]
#[Scope(Scope::SINGLETON)]
class AccommodationController
{
    public function __construct(protected AccommodationServiceInterface $accommodationService) {}

    /**
     * Lấy danh sách cơ sở lưu trú.
     *
     * @param Request $request
     * @return JsonResponse
     */
    #[Get(
        uri: '/',
        description: 'Lấy danh sách khách hàng của doanh nghiệp.',
    )]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->all();

        $per_page = min(50, max(1, (int)($filters['per_page'] ?? 10)));
        $page = max(1, (int)($filters['page'] ?? 1));

        $filters['per_page'] = $per_page;
        $filters['page'] = $page;
        $filters['search'] = $filters['search'] ?? '';

        $accommodations = $this->accommodationService->list($filters);

        return \Vietiso\Core\Http\Response::json([
            'data' => $accommodations,
            'message' => 'List of accommodations retrieved successfully.'
        ]);
    }

    #[Get(
        uri: '/{id}',
        description: 'Lấy chi tiết cơ sở lưu trú theo ID.',
    )]
    public function show(int $id): JsonResponse
    {
        $detail = $this->accommodationService->findById($id);
        $accommodation = $detail['accommodation'];

        $data = [
            'name' => $accommodation['name'],
            'accommodation_type' => [
                'id' => $accommodation['type_id'],
                'name' => $accommodation['type_name']
            ],
            'description' => $accommodation['description'],
            'address_line' => $accommodation['address_line'],
            'province' => [
                'label' => $accommodation['province_name'],
                'value' => $accommodation['province_code'],
            ],
            'ward' => [
                'label' => $accommodation['ward_name'],
                'value' => $accommodation['ward_code'],
            ],
            'phone' => $accommodation['phone'],
            'email' => $accommodation['email'],
            'website' => [
                'type_id' => $accommodation['website_type_id'],
                'website_prefix' => $accommodation['website_prefix'],
                'website_host' => $accommodation['website_host'],
            ],
            'star_class' => $accommodation['star_class'],
            'rating' => [
                'avg'   => round((float)$accommodation['avg_rating'], 1),
                'total' => (int)$accommodation['review_count'],
                'dist'  => [
                    5=>(int)$accommodation['count_5'],
                    4=>(int)$accommodation['count_4'],
                    3=>(int)$accommodation['count_3'],
                    2=>(int)$accommodation['count_2'],
                    1=>(int)$accommodation['count_1']],
            ],
            'policy' => [
                'checkin'  => ['from' => $accommodation['checkin_from'],  'to' => $accommodation['checkin_to']],
                'checkout' => ['from' => $accommodation['checkout_from'], 'to' => $accommodation['checkout_to']],
                'weekend_days' => $accommodation['weekend_days'], // [6,7] = T7,CN
            ],
            'media'      => [
                'logo_url' => $accommodation['logo_url'],
                'cover_url'=>$detail['cover_image'],
                'gallery'=>$detail['gallery_images']
            ],
            'socials'    => $detail['socials'],
        ];

        return \Vietiso\Core\Http\Response::json([
            'data' => $data,
            'message' => 'Accommodation details retrieved successfully.'
        ]);
    }

    #[Post(
        uri: '/',
        description: 'Tạo 1 Cơ sở lưu trú.',
    )]
    public function store(StoreAccommodationDTO $request): JsonResponse
    {
        // Logic to handle the request and create an accommodation
        // This is a placeholder for the actual implementation
        $data = $request->all();
        $accommodation = $this->accommodationService->create($data);

        return \Vietiso\Core\Http\Response::json([
            'data' => $accommodation, //
            'message' => 'Accommodation created successfully.'
        ]);
    }

    #[Put(
        uri: '/{id}',
        description: 'Cập nhật thông tin cơ sở lưu trú.',
    )]
    public function update(int $id, UpdateAccommodationDTO $request): JsonResponse
    {
        $data = $request->all();
        $isUpdate = $this->accommodationService->update($id, $data);

        return \Vietiso\Core\Http\Response::json([
            'message' => 'Accommodation updated successfully.'
        ]);
    }
}