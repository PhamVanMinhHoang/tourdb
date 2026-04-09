<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Collection;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Tour\DTOs\SaleDateDTO;
use Vietiso\Modules\Tour\Models\Tour;
use Vietiso\Modules\Tour\Models\TourSaleDate;

class TourSaleDateService extends BaseService implements TourSaleDateServiceInterface
{
    protected string $model = TourSaleDate::class;

    public function __construct(protected TourSalePriceServiceInterface $tourSalePrice) {}

    public function upsertSaleDate(int $saleDateId, SaleDateDTO $saleDateDTO): bool
    {
        if (empty($saleDateId)) {
            return $this->insertSaleDate($saleDateDTO);
        }

        return $this->updateSaleDate($saleDateId, $saleDateDTO);
    }

    protected function insertSaleDate(SaleDateDTO $saleDateDTO): bool
    {
        return DB::transaction(function () use ($saleDateDTO) {
            if (!empty($rangeDate = $saleDateDTO->range_date)) {
                $from = Date::parse($rangeDate->from);
                $to = Date::parse($rangeDate->to);
                for ($currentDay = $from; $currentDay <= $to; $currentDay->modify('+1 day')) {
                    if (in_array($currentDay->format('N'), $saleDateDTO->weekdays)) {
                        $saleDate = $this->model()->create([
                            'tour_id' => $saleDateDTO->tour_id,
                            'sale_date' => $currentDay,
                            'sale_code' => $this->generateSaleCode(),
                            'seats' => $saleDateDTO->seats,
                            'vehicle_type' => $saleDateDTO->vehicle_type,
                            'return_vehicle_type' => $saleDateDTO->return_vehicle_type,
                            'airline_code' => $saleDateDTO->airline_code,
                            'return_airline_code' => $saleDateDTO->return_airline_code,
                            'aircraft_code' => $saleDateDTO->aircraft_code,
                            'return_aircraft_code' => $saleDateDTO->return_aircraft_code,
                            'departure_time' => $saleDateDTO->departure_time,
                            'return_departure_time' => $saleDateDTO->return_departure_time,
                            'arrival_time' => $saleDateDTO->arrival_time,
                            'return_arrival_time' => $saleDateDTO->return_arrival_time,
                            'release_period' => $saleDateDTO->release_period,
                            'booking_expiration_date' => $saleDateDTO->booking_expiration_date,
                            'tour_itinerary_file' => $saleDateDTO->tour_itinerary_file,
                            'tour_itinerary_file_without_logo' => $saleDateDTO->tour_itinerary_file_without_logo,
                        ]);
                        $this->tourSalePrice->upsertSalePriceForOpenDate(
                            $saleDate->id,
                            $saleDateDTO->sale_prices,
                            false
                        );
                    }
                }
            } else {
                $saleDate = $this->model()->create([
                    'tour_id' => $saleDateDTO->tour_id,
                    'sale_date' => $saleDateDTO->sale_date,
                    'sale_code' => $this->generateSaleCode(),
                    'seats' => $saleDateDTO->seats,
                    'vehicle_type' => $saleDateDTO->vehicle_type,
                    'return_vehicle_type' => $saleDateDTO->return_vehicle_type,
                    'airline_code' => $saleDateDTO->airline_code,
                    'return_airline_code' => $saleDateDTO->return_airline_code,
                    'aircraft_code' => $saleDateDTO->aircraft_code,
                    'return_aircraft_code' => $saleDateDTO->return_aircraft_code,
                    'departure_time' => $saleDateDTO->departure_time,
                    'return_departure_time' => $saleDateDTO->return_departure_time,
                    'arrival_time' => $saleDateDTO->arrival_time,
                    'return_arrival_time' => $saleDateDTO->return_arrival_time,
                    'release_period' => $saleDateDTO->release_period,
                    'booking_expiration_date' => $saleDateDTO->booking_expiration_date,
                    'tour_itinerary_file' => $saleDateDTO->tour_itinerary_file,
                    'tour_itinerary_file_without_logo' => $saleDateDTO->tour_itinerary_file_without_logo,
                ]);
                $this->tourSalePrice->upsertSalePriceForOpenDate(
                    $saleDate->id,
                    $saleDateDTO->sale_prices,
                    false
                );
            }

            return true;
        });
    }

    protected function updateSaleDate(int $saleDateId, SaleDateDTO $saleDateDTO): bool
    {
        return DB::transaction(function () use ($saleDateId, $saleDateDTO) {
            $this->update($saleDateId, [
                'tour_id' => $saleDateDTO->tour_id,
                'sale_date' => $saleDateDTO->sale_date,
                'seats' => $saleDateDTO->seats,
                'vehicle_type' => $saleDateDTO->vehicle_type,
                'return_vehicle_type' => $saleDateDTO->return_vehicle_type,
                'airline_code' => $saleDateDTO->airline_code,
                'return_airline_code' => $saleDateDTO->return_airline_code,
                'aircraft_code' => $saleDateDTO->aircraft_code,
                'return_aircraft_code' => $saleDateDTO->return_aircraft_code,
                'departure_time' => $saleDateDTO->departure_time,
                'return_departure_time' => $saleDateDTO->return_departure_time,
                'arrival_time' => $saleDateDTO->arrival_time,
                'return_arrival_time' => $saleDateDTO->return_arrival_time,
                'release_period' => $saleDateDTO->release_period,
                'booking_expiration_date' => $saleDateDTO->booking_expiration_date,
                'tour_itinerary_file' => $saleDateDTO->tour_itinerary_file,
                'tour_itinerary_file_without_logo' => $saleDateDTO->tour_itinerary_file_without_logo,
            ]);

            return $this->tourSalePrice->upsertSalePriceForOpenDate(
                $saleDateId,
                $saleDateDTO->sale_prices,
                false
            );
        });
    }

    /**
     * Lấy danh sách ngày mở bán của tour.
     * 
     * @param int $tourId
     * @param \Vietiso\Core\Date\Date $month
     */
    public function getTourSaleDates(int $tourId, Date $month): Collection
    {
        $startDate = $month->firstOfMonth()->format('Y-m-d');
        $endDate = $month->lastOfMonth()->format('Y-m-d');
        return $this->model()
            ->where('tour_id', $tourId)
            ->where('sale_date', $startDate, '>=')
            ->where('sale_date', $endDate, '<=')
            ->whereNull('deleted_at')
            ->get();
    }

    /**
     * Lấy danh sách ngày mở bán của doanh nghiệp trên web.
     * 
     * @param int $tourId
     * @param string Y-m-d $startDate
     * @param string Y-m-d $endDate
     */
    public function getBusinessSaleDatesInWeb(
        string $keyword,
        ?string $startDate = null,
        ?string $endDate = null,
        int $perPage = 10
    ): Paginator
    {
        $user = Context::get('user');
        $businessId = $user['business_id'];

        $query = Tour::join('tour_sale_dates', 'tour_sale_dates.tour_id', 'tours.id')
            ->where('tours.business_id', $businessId)
            ->where('has_departure_date', true)
            ->where(function ($query) use ($keyword) {
                $query->where('sale_code', "%{$keyword}%", 'like')
                    ->orWhere('tours.title', "%{$keyword}%", 'like');
            })
            ->whereNull('tours.deleted_at')
            ->whereNull('tour_sale_dates.deleted_at')
            ->groupBy('tours.id');

        if (!empty($startDate) && !empty($endDate)) {
            return $query
                ->where('sale_date', $startDate, '>=')
                ->where('sale_date', $endDate, '<=')
                ->paginate($perPage);
        }

        return $query
            ->where('sale_date', Date::now(), '>=')
            ->paginate($perPage);
    }

    protected function generateSaleCode()
    {
        do {
            $code = 'OD' . strtoupper(substr(bin2hex(random_bytes(8)), 0, 8));
            $count = $this->model()->where('sale_code', $code)->count();
        } while ($count > 0);

        return $code;
    }
}
