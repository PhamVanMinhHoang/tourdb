<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Database\Model\Collection;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Tour\DTOs\SaleDateDTO;

interface TourSaleDateServiceInterface extends BaseServiceInterface
{
    public function upsertSaleDate(int $saleDateId, SaleDateDTO $saleDateDTO): bool;

    /**
     * Lấy danh sách ngày mở bán của tour.
     * 
     * @param int $tourId
     * @param \Vietiso\Core\Date\Date $month
     */
    public function getTourSaleDates(int $tourId, Date $month): Collection;

    /**
     * Lấy danh sách ngày mở bán của doanh nghiệp trên web.
     * 
     * @param int $tourId
     * @param string Y-m-d $startDate
     * @param string Y-m-d $endDate
     */
    public function getBusinessSaleDatesInWeb(
        string $keyword,
        ?string $startDate = null,
        ?string $endDate = null,
        int $perPage = 10
    ): Paginator;
}
