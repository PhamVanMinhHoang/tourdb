<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Tour\DTOs\TourGroupDTO;

interface TourGroupServiceInterface extends BaseServiceInterface
{
    /**
     * Cập nhật hoặc thêm mới một group trong tour.
     */
    public function upsertTourGroup(int $tourGroupId, TourGroupDTO $tourGroupDTO): bool;

    /**
     * Cập nhật trạng thái active của một group trong tour.
     */
    public function updateIsActive(int $tourGroupId, bool $isActive): bool;
}