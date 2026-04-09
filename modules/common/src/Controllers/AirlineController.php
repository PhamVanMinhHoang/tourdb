<?php

namespace Vietiso\Modules\Common\Controllers;

use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Modules\Common\Models\Airline;

#[Group('api/airline')]
class AirlineController
{
    #[Get(
        uri: '',
        description: 'Danh sách hãng hàng không.',
    )]
    public function getAirlines()
    {
        $airlines = Airline::whereNull('deleted_at')->get();
        return Response::json([
            'message' => 'Get airlines successful.',
            'airlines' => $airlines
        ]);
    }
}