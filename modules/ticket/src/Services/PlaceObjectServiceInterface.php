<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface PlaceObjectServiceInterface extends BaseServiceInterface
{
    /**
     * Lấy danh sách loại vé theo điểm tham quan.
     *
     * @param int $place_id
     * @param string $lang_id
     * @return Collection
     */
    public function getObjectsByPlaceId(int $place_id): Collection;
}
