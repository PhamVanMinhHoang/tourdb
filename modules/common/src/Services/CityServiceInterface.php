<?php

namespace Vietiso\Modules\Common\Services;

use Vietiso\Core\Collection\Collection;

interface CityServiceInterface
{
    public function getCities(): Collection;
}