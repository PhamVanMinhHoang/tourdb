<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Collection;
use Vietiso\Core\Database\Query\JoinClause;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Tour\DTOs\DefaultGroupPriceDTO;
use Vietiso\Modules\Tour\Enums\CustomerType;
use Vietiso\Modules\Tour\Models\TourSalePrice;

class TourSalePriceService extends BaseService implements TourSalePriceServiceInterface
{
    protected string $model = TourSalePrice::class;

    /**
     * Lưu giá mặc định cho một nhóm của tour.
     * Giá mặc định này là giá của tour khi không có ngày khởi hành.
     */
    public function saveDefaultPriceForGroup(DefaultGroupPriceDTO $defaultGroupPriceDTO): bool
    {
        $tourSalePrice = $this->model()
            ->where('group_id', $defaultGroupPriceDTO->group_id)
            ->where('sale_date_id', 0)
            ->first();

        $fields = [
            'sale_date_id' => 0,
            'group_id' => $defaultGroupPriceDTO->group_id,
            'level_id' => 0,
        ];

        if ($defaultGroupPriceDTO->customer_type == CustomerType::AGENT->value) {
            $fields['price_agent'] = $defaultGroupPriceDTO->price;
        } else if ($defaultGroupPriceDTO->customer_type == CustomerType::ALLIANCE->value) {
            $fields['price_alliance'] = $defaultGroupPriceDTO->price;
        } else if ($defaultGroupPriceDTO->customer_type == CustomerType::RETAIL->value) {
            $fields['price_retail'] = $defaultGroupPriceDTO->price;
        }

        if (empty($tourSalePrice)) {
            return $this->insert($fields);
        }

        return $this->update($tourSalePrice->id, $fields);
    }

    /**
     * Lấy giá mặc định cho tất cả các nhóm của tour.
     */
    public function getDefaultPricesForGroups(int $tourId, ?bool $active = null): Collection
    {
        $query = $this->model()
            ->rightJoin('tour_groups', function (JoinClause $join) {
                $join->on('tour_groups.id', 'tour_sale_prices.group_id')
                    ->where('sale_date_id', 0);
            })
            ->where('tour_groups.tour_id', $tourId)
            ->whereNull('tour_groups.deleted_at')
            ->select(
                'tour_groups.id',
                'tour_groups.name',
                'tour_groups.from',
                'tour_groups.to',
                'tour_groups.group_type',
                'tour_groups.is_active',
                'tour_sale_prices.price_retail',
                'tour_sale_prices.price_agent',
                'tour_sale_prices.price_alliance',
            )
            ->addSelectRaw('if (default_tour_sale_prices.id is null, 0, cast(default_tour_sale_prices.id as char)) as sale_price_id')
            ->oldest('tour_groups.group_type');

        if (is_bool($active)) {
            $query->where('tour_groups.is_active', $active);
        }

        return $query->get();
    }

    /**
     * Thêm hoặc sửa giá sale cho ngày mở bán.
     * 
     * @param int $saleDateId
     * @param \Vietiso\Modules\Tour\DTOs\SalePriceDTO[] $salePrices
     */
    public function upsertSalePriceForOpenDate(
        int $saleDateId,
        array $salePrices,
        bool $transaction = true
    ): bool
    {
        $upsert = function () use ($saleDateId, $salePrices) {
            $groupIds = [];
            foreach ($salePrices as $salePrice) {
                $groupIds[] = $salePrice->group_id;
            }
            $oldSaleDates = $this->model()
                ->where('sale_date_id', $saleDateId)
                ->whereIn('group_id', $groupIds)
                ->get();

            foreach ($salePrices as $salePrice) {
                if ($oldSaleDates->contains('group_id', $salePrice->group_id)) {
                    $this->update($oldSaleDates->firstWhere('group_id', $salePrice->group_id)->id, $salePrice);
                } else {
                    $salePrice = $salePrice->toArray();
                    $this->model()->create([
                        'sale_date_id' => $saleDateId,
                        ...$salePrice
                    ]);
                }
            }

            return true;
        };
        if ($transaction) {
            return DB::transaction($upsert);
        }

        return $upsert();
    }
}
