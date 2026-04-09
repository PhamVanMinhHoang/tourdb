<?php

namespace Vietiso\Modules\Common\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Core\HttpClient\Facade\Http;

class CityService implements CityServiceInterface
{
    public function getCities(): Collection
    {
        $res = Http::connect()->post('get-cities');
        if ($res->successful()) {
            return collect($res->json('cities'));
        }

        return collect();
    }
}