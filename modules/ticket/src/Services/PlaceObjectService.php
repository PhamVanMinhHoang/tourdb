<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Ticket\Models\PlaceObject;

class PlaceObjectService extends BaseService implements PlaceObjectServiceInterface
{
    protected string $model = PlaceObject::class;

    /**
     * Lấy danh sách loại vé theo điểm tham quan.
     *
     * @param int $place_id
     * @param string $lang_id
     * @return Collection
     */
    public function getObjectsByPlaceId(int $place_id): Collection
    {
        return PlaceObject::select(
            'id',
            'place_id',
            'title',
            'description',
            'lang_id',
            'is_default',
            'order_no'
        )
            ->where('place_id', $place_id)
            ->whereNull('deleted_at')
            ->orderBy('order_no', 'desc')
            ->get();
    }
}
