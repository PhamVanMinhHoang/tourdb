<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Database\Model\Collection;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Tour\Models\RelatedTour;

class RelatedTourService extends BaseService implements RelatedTourServiceInterface
{
    protected string $model = RelatedTour::class;

    public function listRelatedTour(int $tourId): Collection
    {
        return $this->model()
            ->where('from_tour_id', $tourId)
            ->orWhere('to_tour_id', $tourId)
            ->get();
    }
}
