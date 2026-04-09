<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Collection;
use Vietiso\Core\Database\Query\JoinClause;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Tour\Models\TourCategory;

class TourCategoryService extends BaseService implements TourCategoryServiceInterface
{
    protected string $model = TourCategory::class;

    /**
     * Lấy danh sách nhóm tour.
     *
     * @return \Vietiso\Core\Database\Model\Collection<\Vietiso\Modules\Tour\Models\TourType>
     */
    public function getListTourCategories(string $langId, int $businessId = 0): Collection
    {
        $query = $this->model()->where('business_id', 0);
        if ($businessId > 0) {
            $query->orWhere('business_id', $businessId);
        }

        return $query->latest()->get();
    }

    /**
     * Lấy danh sách tour categories với selected của tour đã chọn.
     */
    public function getTourCategoriesWithSelected(int $tourId, string $langId): Collection
    {
        $tourCategories = $this->model()
            ->leftJoin('tour_tour_categories', function (JoinClause $join) use ($tourId) {
                $join->on('tour_tour_categories.tour_category_id', 'tour_categories.id')
                    ->where('tour_tour_categories.tour_id', $tourId);
            })
            ->select('tour_categories.*')
            ->addSelectRaw('if(default_tour_tour_categories.id is null, false, true) as selected')
            ->where('tour_categories.lang_id', $langId)
            ->whereNull('tour_tour_categories.deleted_at')
            ->get();

        return $tourCategories->map(function ($tourCategory) {
            $tourCategory->id = (string) $tourCategory->id;
            return $tourCategory;
        });
    }

    /**
     * Lưu danh sách tour categories.
     */
    public function saveTourCategories(int $tourId, array $categoryIds): bool
    {
        return DB::transaction(function () use ($tourId, $categoryIds) {
            $oldTourCategories = DB::query()
                ->table('tour_tour_categories')
                ->where('tour_id', $tourId)->get();
            foreach ($categoryIds as $categoryId) {
                $find = false;
                foreach ($oldTourCategories as $index => $oldTourCategory) {
                    if ($oldTourCategory['tour_category_id'] == $categoryId) {
                        $find = true;
                        $oldTourCategories->forget([$index]);
                        break;
                    }
                }

                if (!$find) {
                    DB::query()->table('tour_tour_categories')->insert([
                        'id' => Snowflake::id(),
                        'tour_id' => $tourId,
                        'tour_category_id' => $categoryId,
                        'created_at' => Date::now()
                    ]);
                }
            }

            if ($oldTourCategories->isNotEmpty()) {
                DB::query()->table('tour_tour_categories')
                    ->whereIn('id', $oldTourCategories->pluck('id'))
                    ->update([
                        'deleted_at' => Date::now()
                    ]);
            }

            return true;
        });
    }
}
