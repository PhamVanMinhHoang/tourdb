<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface RelatedTourServiceInterface extends BaseServiceInterface
{
    public function listRelatedTour(int $tourId): Collection;
}