<?php

namespace Vietiso\Modules\Country\Repositories\Implements;

use Vietiso\Modules\Country\Models\Country;
use Vietiso\Modules\Country\Repositories\Interfaces\CountryRepositoryInterface;

class CountryRepository implements CountryRepositoryInterface
{
    /**
     * Lấy quốc gia theo id
     * @param int $id
     * @return array
     */
    public function getCountryById(int $id): array
    {
        $country = Country::find($id);

        if ($id <= 0) {
            throw new \InvalidArgumentException("ID must be a positive integer.");
        }

        return [
            'id' => $id,
            'name' => $country->name ?? 'Unknown Country',
            'code' => $country->code ?? 'Unknown Code',
        ];
    }

    /**
     * Lấy quôc gia theo mã
     * @param string $code
     * @return array
     */
    public function getCountryByCode(string $code): array
    {
        $country = Country::where('code', $code)->first();

        return [
            'id' => $country['id'],
            'name' => $country['name'],
            'code' => $country['code'],
        ];
    }
}