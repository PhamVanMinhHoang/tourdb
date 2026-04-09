<?php

namespace Vietiso\Modules\Country\Controllers;

use Throwable;
use Vietiso\Core\Http\JsonResponse;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Country\Models\Country;
use Vietiso\Modules\Country\Repositories\Interfaces\CountryRepositoryInterface;

#[Group(
    prefix: 'api/countries',
    middlewares: [AuthMiddleware::class]
)]
class CountryController
{
    public function __construct(protected CountryRepositoryInterface $countryRepository) {}

    #[Post(
        uri: '/list-option',
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'Lấy danh sách quốc gia',
    )]
    public function listOption(Request $request)
    {
        $langId     = $request->getPreferredLanguage() ?? 'en';
        $orderField = $request->input('order_field', 'name');
        $orderBy    = $request->input('order_by', 'asc');

        $countries = Country::select('code as value', 'name as label')
            ->where('lang_id', $langId)
            ->orderBy($orderField, $orderBy)
            ->get();

        return Response::json([
            'message'   => 'Get country successful',
            'data'      => $countries
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Get(
        uri: '/{id}',
        description: 'Lấy thông tin quốc gia theo ID',
    )]
    public function getCountryById(int $id): JsonResponse
    {
        $country = $this->countryRepository->getCountryById($id);

        if (!$country) {
            return Response::json([
                'message' => 'Country not found',
            ], 404);
        }

        return Response::json([
            'message' => 'Get country successful',
            'data' => $country,
        ]);
    }
}
