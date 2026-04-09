<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Common\Enums\PriceType;

interface TicketPriceServiceInterface extends BaseServiceInterface
{
    /**
     * Lấy danh sách giá vé theo đối tượng của ID vé.
     *
     * @param int $ticket_id
     * @param string $year_month
     * @return Collection
     */
    public function getListPricePlaceObjectByTicketId(int $ticket_id, string $year_month): Collection;

    /**
     * Lấy giá vé theo ngày của tất cả vé theo điểm.
     */
    public function getTicketPriceByDate(iterable $ticket_ids, string $sale_date, int $type_week_price): Collection;

    /**
     * Lấy danh sách giá vé theo ID.
     */
    public function getListTicketPriceByIds(iterable $ticketPriceIds, PriceType $priceType): Collection;

    /**
     * Lấy danh sách giá vé mặc định theo ID vé.
     *
     * @param int $ticket_id
     * @return Collection
     */
    public function getListPriceDefaultByTicketId(int $ticket_id): Collection;

    /**
     * Lấy business_id theo ticket_price_id
     *
     * @param int $ticket_price_id
     * @return int|null
     */
    public function getBusinessIdByTicketPriceId(int $ticket_price_id): ?int;

    /**
     * Lấy giá min của tất cả vé trong ngày
     * 
     * @param iterable $ticket_ids
     * @param string $sale_date
     * @param int $type_week_price
     * @return Collection
     */
    public function getTicketPriceMinByDate(
        iterable $ticket_ids,
        string $sale_date,
        int $type_week_price
    ): Collection;

    /**
     * Lấy place_id theo ticket_price_id
     *
     * @param int $ticket_price_id
     * @return int|null
     */
    public function getPlaceIdByTicketPriceId(int $ticket_price_id): ?int;
}