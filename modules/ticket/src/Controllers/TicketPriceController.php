<?php

namespace Vietiso\Modules\Ticket\Controllers;

use Carbon\CarbonPeriod;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Delete;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Common\Enums\TypeWeek;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Ticket\Services\PlaceObjectServiceInterface;
use Vietiso\Modules\Ticket\Models\Ticket;
use Vietiso\Modules\Ticket\Services\TicketObjectServiceInterface;
use Vietiso\Modules\Ticket\Models\TicketPrice;
use Vietiso\Modules\Ticket\Services\TicketPriceService;

#[Group(
    prefix: 'api/ticket-prices',
    middlewares: [AuthMiddleware::class]
)]
class TicketPriceController
{
    protected PlaceObjectServiceInterface $placeObjectService;
    protected TicketObjectServiceInterface $ticketObjectService;

    public function __construct(
        PlaceObjectServiceInterface $placeObjectService,
        TicketObjectServiceInterface $ticketObjectService
    ) {
        $this->placeObjectService = $placeObjectService;
        $this->ticketObjectService = $ticketObjectService;
    }

    #[Post(
        uri: '/store',
        description: 'Thêm hoặc sửa giá vé',
    )]
    public function store(Request $request)
    {
        $success = DB::transaction(function () use ($request) {
            $fields = $request->all();
            ###
            $lang_id = $request->getPreferredLanguage() ?? 'vi';
            $fields['lang_id']  = $lang_id;
            ###
            $ticket_id          = $fields['ticket_id'] ?? 0;
            $place_object_id    = $fields['place_object_id'] ?? 0;
            $sale_date_single   = $fields['sale_date_single'] ?? '';
            $sale_date_range    = $fields['sale_date_range'] ?? [];
            $type_week          = $fields['type_week'] ?? 0;
            if (!empty($sale_date_single)) {
                $sale_date = Date::createFromFormat('d/m/Y', $sale_date_single)->format('Y/m/d');
                $fields['sale_date'] = $sale_date;
                unset($fields['sale_date_single'], $fields['sale_date_range']);
                ###
                $result = TicketPrice::updateOrCreate(
                    [
                        'sale_date'         => $sale_date,
                        'ticket_id'         => $ticket_id,
                        'place_object_id'   => $place_object_id,
                        'type_week'         => $type_week,
                        'is_default'        => 0,
                    ],
                    $fields
                );
                return $result;
            } elseif (!empty($sale_date_range)) {
                unset($fields['sale_date_single'], $fields['sale_date_range']);
                $result = [];
                foreach ($sale_date_range as $item) {
                    $fields['sale_date'] = Date::createFromFormat('d/m/Y', $item)->format('Y/m/d');
                    $result[] = TicketPrice::updateOrCreate(
                        [
                            'sale_date'         => $fields['sale_date'],
                            'ticket_id'         => $ticket_id,
                            'place_object_id'   => $place_object_id,
                            'type_week'         => $type_week,
                            'is_default'        => 0,
                        ],
                        $fields
                    );
                }
                return $result;
            }
            return Response::json([
                'message' => 'Có lỗi đã xảy ra',
            ], 500);
        });

        if ($success) {
            return Response::json([
                'message' => 'Thêm/Cập nhật thành công',
                'data' => $success,
            ], 201);
        }
    }

    #[Post(
        uri: '/default/store',
        description: 'Thêm hoặc sửa giá vé mặc định',
    )]
    public function defaultStore(Request $request)
    {
        $success = DB::transaction(function () use ($request) {
            $fields = $request->all();
            ###
            $lang_id = $request->getPreferredLanguage() ?? 'vi';
            $fields['lang_id']  = $lang_id;
            ###
            $ticket_id          = (int)$fields['ticket_id'] ?? 0;
            $place_object_id    = (int)$fields['place_object_id'] ?? 0;
            $sale_date_single   = $fields['sale_date_single'] ?? '';
            $type_week          = (int)$fields['type_week'] ?? 0;
            if (!empty($sale_date_single)) {
                $sale_date = Date::createFromFormat('d/m/Y', $sale_date_single)->format('Y/m/d');
                unset($fields['sale_date_single'], $fields['quantity']);
                ###
                $result = TicketPrice::updateOrCreate(
                    [
                        'sale_date'         => $sale_date,
                        'ticket_id'         => $ticket_id,
                        'place_object_id'   => $place_object_id,
                        'type_week'         => $type_week,
                        'is_default'        => 1,
                        'quantity'          => 999999999,
                    ],
                    $fields
                );
                return $result;
            }
            return Response::json([
                'message' => 'Có lỗi đã xảy ra',
            ], 500);
        });

        if ($success) {
            return Response::json([
                'message' => 'Thêm/Cập nhật thành công',
                'data' => $success,
            ], 201);
        }
    }
}
