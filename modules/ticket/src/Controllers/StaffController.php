<?php

namespace Vietiso\Modules\Ticket\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Modules\Common\Helpers\Company;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Ticket\Models\CounterPotentialContact;
use Vietiso\Modules\Ticket\Services\Contracts\PlaceServiceInterface;

#[Group(
    prefix: 'api/staffs',
    middlewares: [AuthMiddleware::class]
)]
class StaffController
{
    protected PlaceServiceInterface $placeService;

    public function __construct(PlaceServiceInterface $placeService)
    {
        $this->placeService = $placeService;
    }

    /**
     * Lấy danh sách nhân viên của business theo quầy vé
     * @param Request $request
     */
    #[Get(
        uri: '/',
        description: 'Lấy danh sách nhân viên của business theo quầy vé',
    )]
    public function listStaff(Request $request)
    {
        $businessId = Context::get('user.business_id');
        $counter_id = $request->input('counter_id');

        $listStaff = Company::listStaff($businessId);

        $query = CounterPotentialContact::query();
        if (!empty($counter_id)) {
            $query->where('counter_id', $counter_id);
        }
        $staffByCounter = $query->pluck('potential_contact_id')->toArray();

        // In ra mảng nhân viên mới với id và name nếu key của $listStaff == value của $staffByCounter
        $staff = [];
        foreach ($listStaff as $key => $value) {
            if (in_array($key, $staffByCounter)) {
                $staff[] = [
                    'id' => $key,
                    'name' => $value
                ];
            }
        }

        return Response::json([
            'message' => 'Lấy danh sách nhân viên thành công',
            'data' => $staff
        ], 200);

    }
}