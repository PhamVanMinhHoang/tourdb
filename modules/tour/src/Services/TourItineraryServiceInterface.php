<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Database\Model\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Tour\DTOs\SortItineraryDTO;
use Vietiso\Modules\Tour\DTOs\TourItineraryDTO;

interface TourItineraryServiceInterface extends BaseServiceInterface
{
    /**
     * Upsert itinerary của tour.
     */
    public function upsertItinerary(int $tourItineraryId, TourItineraryDTO $tourItineraryDTO): bool;

    /**
     * Lấy danh sách hành trình của tour.
     */
    public function getTourItineraries(int $tourId, string $keywords = ''): Collection;

    /**
     * Đồng bộ hành trình của tour.
     * 
     * @param int $tourId
     * @param \Vietiso\Modules\Tour\DTOs\SyncItinerary[] $itineraries
     */
    public function sync(int $tourId, array $itineraries): void;

    /**
     * Sắp xếp itinerary tour.
     */
    public function sortItinerary(iterable $itineraryIds): bool;
}