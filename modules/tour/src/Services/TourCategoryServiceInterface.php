<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Database\Model\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface TourCategoryServiceInterface extends BaseServiceInterface
{
    /**
     * Lấy danh sách nhóm tour.
     *
     * @return \Vietiso\Core\Database\Model\Collection<\Vietiso\Modules\Tour\Models\TourType>
     */
    public function getListTourCategories(string $langId, int $businessId = 0): Collection;

    /**
     * Lấy danh sách tour categories với selected của tour đã chọn.
     */
    public function getTourCategoriesWithSelected(int $tourId, string $langId): Collection;

    /**
     * Lưu danh sách tour categories.
     */
    public function saveTourCategories(int $tourId, array $categoryIds): bool;
}
