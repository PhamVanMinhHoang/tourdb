<?php

namespace Vietiso\Modules\Accommodation\Repositories\Interfaces;

use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface AccommodationSocialRepositoryInterface extends BaseServiceInterface
{
    public function listByAccommodation(int $accId): Collection;
    public function create(array $data): int;
    /**
     * Xoá các dòng social của 1 accommodation
     * @param int $accId
     * @return int Số dòng bị xoá
     */
    public function deleteByAccommodation(int $accId): int;

}