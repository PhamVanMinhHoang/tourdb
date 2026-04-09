<?php

namespace Vietiso\Modules\Country\Repositories\Interfaces;

use Throwable;

interface CountryRepositoryInterface
{
    /**
     * Lấy quốc gia theo id
     * @return array
     * @throws Throwable
     * @param int $id
     */
    public function getCountryById(int $id): array;

    /**
     * Lấy quốc gia theo code
     * @return array
     * @throws Throwable
     * @param string $code
     */
    public function getCountryByCode(string $code): array;

}