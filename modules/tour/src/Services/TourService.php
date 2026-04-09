<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Query\JoinClause;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Pagination\Paginator;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Tour\DTOs\ActiveDTO;
use Vietiso\Modules\Tour\DTOs\ConfigAgeDTO;
use Vietiso\Modules\Tour\DTOs\DepartureTypeDTO;
use Vietiso\Modules\Tour\DTOs\DepositDTO;
use Vietiso\Modules\Tour\DTOs\FinalPaymentTimeDTO;
use Vietiso\Modules\Tour\DTOs\SearchTourDTO;
use Vietiso\Modules\Tour\DTOs\SyncTourDTO;
use Vietiso\Modules\Tour\DTOs\TourGalleryDTO;
use Vietiso\Modules\Tour\DTOs\TourOverviewDTO;
use Vietiso\Modules\Tour\Enums\GroupType;
use Vietiso\Modules\Tour\Models\Tour;
use Vietiso\Modules\Tour\Models\TourGallery;
use Vietiso\Modules\Tour\Models\TourGroup;

class TourService extends BaseService implements TourServiceInterface
{
    protected string $model = Tour::class;

    public function __construct(protected TourItineraryServiceInterface $tourItineraryService)
    {
    }

    /**
     * Lấy danh sách tour của doanh nghiệp.
     */
    public function getBusinessTours(int $businessId, SearchTourDTO $searchTourDTO): Paginator
    {
        $query = $this->model();
        $query->where('business_id', $businessId);
        $query->whereNull('deleted_at');
        if ($searchTourDTO->keyword) {
            $query->where(function (JoinClause $query) use ($searchTourDTO) {
                $query->where('title', "%{$searchTourDTO->keyword}%", 'like')
                    ->orWhere('trip_code', "%{$searchTourDTO->keyword}%", 'like');
            });
        }
        if ($searchTourDTO->is_online !== null) {
            $query->where('is_online', $searchTourDTO->is_online);
        }
        if ($searchTourDTO->number_day > 0) {
            $query->where('number_day', $searchTourDTO->number_day);
        }
        return $query->paginate($searchTourDTO->per_page);
    }

    /**
     * Tạo tour rỗng mới.
     */
    public function createTourEmpty(string $langId): Tour
    {
        return DB::transaction(function () use ($langId) {
            $tour = $this->model()->create([
                'lang_id' => $langId,
                'deleted_at' => Date::now()
            ]);

            $this->createDefaultAdultGroup($tour->id);
            return $tour;
        });
    }

    /**
     * Save overview của tour.
     */
    public function saveOverview(int $tourId, TourOverviewDTO $tourOverviewDTO): Tour|false
    {
        if (!$tourId) {
            if (!empty($tour = $this->model()->create($tourOverviewDTO))) {
                return $tour;
            }

            return false;
        }

        $tour = $this->model()->find($tourId);
        if ($tour->update($tourOverviewDTO)) {
            return $tour;
        }

        return false;
    }

    /**
     * Cập nhật attribute value của tour.
     */
    public function updateAttributeValue(int $tourId, string $field, string $value): int|false
    {
        $attributeId = DB::query()
            ->table('tour_attributes')
            ->where('name', $field)
            ->whereNull('deleted_at')
            ->value('id');

        if ($attributeId) {
            $attributeValueId = DB::query()
                ->table('tour_attribute_value')
                ->where('tour_attribute_id', $attributeId)
                ->where('tour_id', $tourId)
                ->whereNull('deleted_at')
                ->value('id');

            if ($attributeValueId > 0) {
                return DB::query()
                    ->table('tour_attribute_value')
                    ->where('id', $attributeValueId)
                    ->update([
                        'tour_attribute_id' => $attributeId,
                        'tour_id' => $tourId,
                        'value' => $value,
                        'created_at' => Date::now()
                    ]);
            } else {
                return DB::query()
                    ->table('tour_attribute_value')
                    ->insert([
                        'id' => Snowflake::id(),
                        'tour_attribute_id' => $attributeId,
                        'tour_id' => $tourId,
                        'value' => $value,
                        'created_at' => Date::now()
                    ]);
            }
        }

        return false;
    }

    /**
     * Cập nhật độ tuổi phù hợp đi tour.
     */
    public function updateConfigAge(int $tourId, ConfigAgeDTO $configAge): int|false
    {
        return $this->update($tourId, [
            'from_age' => $configAge->from_age ?? 0,
            'to_age' => $configAge->to_age ?? 0,
        ]);
    }

    /**
     * Cập nhật hoặc thêm gallery của tour.
     */
    public function upsertGallery(int $tourGalleryId, TourGalleryDTO $tourGalleryDTO): bool
    {
        if (empty($tourGalleryId)) {
            return (bool) TourGallery::create($tourGalleryDTO);
        }

        $tourGallery = TourGallery::find($tourGalleryId);
        return (bool) $tourGallery->update($tourGalleryDTO);
    }

    /**
     * Xoá gallery của tour.
     */
    public function deleteGallery(int $tourGalleryId): bool
    {
        $tourGallery = TourGallery::find($tourGalleryId);
        return (bool) $tourGallery->update([
            'deleted_at' => Date::now(),
        ]);
    }

    /**
     * Cập nhật trạng thái của tour.
     */
    public function updateIsActive(int $tourId, ActiveDTO $activeDTO): bool
    {
        return $this->update($tourId, [
            'is_active' => $activeDTO->is_active
        ]);
    }

    /**
     * Đồng bộ tour.
     */
    public function sync(int $tourId, SyncTourDTO $syncTourDTO): bool
    {
        return DB::transaction(function () use ($tourId, $syncTourDTO) {
            $fields = [
                'trip_code' => $syncTourDTO->trip_code,
                'title' => $syncTourDTO->title,
                'image' => $syncTourDTO->image,
                'number_day' => $syncTourDTO->number_day,
                'number_night' => $syncTourDTO->number_night,
                'deposit' => $syncTourDTO->deposit,
                'share_agent' => $syncTourDTO->share_agent,
                'lang_id' => $syncTourDTO->lang_id,
                'tour_format' => $syncTourDTO->tour_format,
                'business_id' => $syncTourDTO->business_id,
            ];
            if ($tourId) {
                $this->update($tourId, $fields);
            } else {
                $tour = $this->model()->create($fields);
                $tourId = $tour->id;
            }

            $this->updateAttributeValue($tourId, 'note', $syncTourDTO->note);
            $this->updateAttributeValue($tourId, 'highlight', $syncTourDTO->highlight);
            $this->updateAttributeValue($tourId, 'included', $syncTourDTO->included);
            $this->updateAttributeValue($tourId, 'excluded', $syncTourDTO->excluded);
            $this->updateAttributeValue($tourId, 'cancellation_policy', $syncTourDTO->cancellation_policy);

            $this->tourItineraryService->sync($tourId, $syncTourDTO->itineraries);
            return true;
        });
    }

    /**
     * Cập nhật tour có ngày khởi hành hay không.
     */
    public function updateDepartureStatus(int $tourId, bool $departureStatus): bool
    {
        return $this->update($tourId, [
            'has_departure_date' => $departureStatus
        ]);
    }

    /**
     * Lưu thông tin deposit tour.
     */
    public function updateDeposit(int $tourId, DepositDTO $depositDTO): bool
    {
        return $this->update($tourId, [
            'deposit' => $depositDTO->deposit,
        ]);
    }

    /**
     * Lưu thông tin loại khởi hành tour.
     */
    public function updateDepartureType(int $tourId, DepartureTypeDTO $departureTypeDTO): bool
    {
        return $this->update($tourId, [
            'departure_type' => $departureTypeDTO->departure_type,
        ]);
    }

    /**
     * Lưu thông tin thời điểm thanh toán cuối tour.
     */
    public function updateFinalPaymentTime(int $tourId, FinalPaymentTimeDTO $departureTypeDTO): bool
    {
        return $this->update($tourId, [
            'final_payment_time' => $departureTypeDTO->final_payment_time,
        ]);
    }

    /**
     * Cập nhật thông tin chia sẻ tour.
     */
    public function shareTour(int $tourId, string $field, bool $status): bool
    {
        return $this->update($tourId, [
            $field => $status,
        ]);
    }

    /**
     * Lưu thông tin giá tour.
     */
    public function savePriceSingleRoom(int $tourId, float $price): bool
    {
        return $this->update($tourId, [
            'price_single_room' => $price,
        ]);
    }

    protected function createDefaultAdultGroup(int $tourId)
    {
        TourGroup::create([
            'tour_id' => $tourId,
            'name' => 'Người lớn',
            'from' => 1,
            'to' => 10,
            'group_type' => GroupType::ADULT->value,
        ]);
    }
}