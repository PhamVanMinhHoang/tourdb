<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Database\Model\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Tour\DTOs\DefaultGroupPriceDTO;

interface TourSalePriceServiceInterface extends BaseServiceInterface
{
    /**
     * Lưu giá mặc định cho một nhóm của tour.
     * Giá mặc định này là giá của tour khi không có ngày khởi hành.
     */
    public function saveDefaultPriceForGroup(DefaultGroupPriceDTO $defaultGroupPriceDTO): bool;

    /**
     * Lấy giá mặc định cho từng nhóm của tour.
     */
    public function getDefaultPricesForGroups(int $tourId, ?bool $active = null): Collection;

    /**
     * Thêm hoặc sửa giá sale cho ngày mở bán.
     * 
     * @param int $saleDateId
     * @param \Vietiso\Modules\Tour\DTOs\SalePriceDTO[] $salePrices
     */
    public function upsertSalePriceForOpenDate(int $saleDateId, array $salePrices, bool $transaction = true): bool;
}
