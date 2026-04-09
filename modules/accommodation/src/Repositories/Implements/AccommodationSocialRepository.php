<?php

namespace Vietiso\Modules\Accommodation\Repositories\Implements;

use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Log\Log;
use Vietiso\Modules\Accommodation\Models\AccommodationSocial;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\AccommodationSocialRepositoryInterface;
use Vietiso\Modules\Common\Services\BaseService;

class AccommodationSocialRepository extends BaseService implements AccommodationSocialRepositoryInterface
{
    protected string $model = AccommodationSocial::class;

    /** Lấy các dòng social hiện có của 1 accommodation */
    public function listByAccommodation(int $accId): Collection
    {
        $query = DB::query()->table('accommodation_socials as s')
            ->where('s.accommodation_id', $accId)
            ->orderBy('s.sort_order')->orderBy('s.id')
            ->select('s.id','s.social_type_id','s.url','s.sort_order');

        return $query->get();
    }
    public function create(array $data): int
    {
        try {
            return $this->model()->insert($data);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return false;
        }
    }

    /**
     * Xoá các dòng social của 1 accommodation
     * @param int $accId
     * @return int Số dòng bị xoá
     */
    public function deleteByAccommodation(int $accId): int
    {
        try {
            return $this->model()->where('accommodation_id', $accId)->delete();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return false;
        }
    }
}