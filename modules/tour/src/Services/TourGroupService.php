<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Tour\DTOs\TourGroupDTO;
use Vietiso\Modules\Tour\Models\TourGroup;

class TourGroupService extends BaseService implements TourGroupServiceInterface
{
    protected string $model = TourGroup::class;

    /**
     * Cập nhật hoặc thêm mới một group trong tour.
     */
    public function upsertTourGroup(int $tourGroupId, TourGroupDTO $tourGroupDTO): bool
    {
        if ($tourGroupId) {
            return (bool) $this->update($tourGroupId, $tourGroupDTO);
        }

        return (bool) $this->insert($tourGroupDTO);
    }

    /**
     * Cập nhật trạng thái active của một group trong tour.
     */
    public function updateIsActive(int $tourGroupId, bool $isActive): bool
    {
        return (bool) $this->update($tourGroupId, [
            'is_active' => $isActive
        ]);
    }
}