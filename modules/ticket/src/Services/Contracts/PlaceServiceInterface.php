<?php

namespace Vietiso\Modules\Ticket\Services\Contracts;

use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Ticket\Models\Place;

interface PlaceServiceInterface
{
    public function listPlaceBooking(int $place_id, $lang_id, array $params): array;

    /**
     * Lấy thông tin điểm bán theo ID giá vé.
     */
    public function getPlaceByTicketPriceId(int $ticketPriceId): ?Place;

    public function getPlaceByDomain(string $domain): ?Place;
}