<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Collection;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Tour\DTOs\TourItineraryDTO;
use Vietiso\Modules\Tour\Models\ItineraryDestination;
use Vietiso\Modules\Tour\Models\MealItinerary;
use Vietiso\Modules\Tour\Models\TourItinerary;

class TourItineraryService extends BaseService implements TourItineraryServiceInterface
{
    protected string $model = TourItinerary::class;

    /**
     * Upsert itinerary của tour.
     */
    public function upsertItinerary(int $tourItineraryId, TourItineraryDTO $tourItineraryDTO): bool
    {
        $fields = $tourItineraryDTO->toArray();
        if (empty($tourItineraryId)) {
            return DB::transaction(function () use ($fields) {
                $mealIds = $fields['meal_ids'];
                $cityIds = $fields['city_ids'];
                unset($fields['meal_ids']);
                unset($fields['city_ids']);

                $fields['day'] = $this
                    ->model()
                    ->where('tour_id', $fields['tour_id'])
                    ->whereNull('deleted_at')
                    ->latest('day')
                    ->value('day') + 1;
                $tourItinerary = $this->model()->create($fields);
                $this->syncMeal($tourItinerary->id, $mealIds);
                $this->syncDestination($tourItinerary->id, $cityIds);
                return true;
            });
        }

        return DB::transaction(function () use ($fields, $tourItineraryId) {
            $this->syncMeal($tourItineraryId, $fields['meal_ids']);
            $this->syncDestination($tourItineraryId, $fields['city_ids']);
            unset($fields['meal_ids']);
            unset($fields['city_ids']);
            return $this->update($tourItineraryId, $fields);
        });
    }

    /**
     * Đồng bộ hành trình của tour.
     * 
     * @param \Vietiso\Modules\Tour\DTOs\SyncItinerary[] $itineraries
     */
    public function sync(int $tourId, array $itineraries): void
    {
        $oldItineraries = $this->getTourItineraries($tourId);
        foreach ($itineraries as $itinerary) {
            $find = false;
            foreach ($oldItineraries as $oldItinerary) {
                if ($itinerary->day == $oldItinerary->day) {
                    $this->update($oldItinerary->id, [
                        'title' => $itinerary->title,
                        'content' => $itinerary->content,
                        'image' => $itinerary->image,
                    ]);

                    if (!empty($itinerary->meal_ids)) {
                        $this->syncMeal($oldItinerary->id, $itinerary->meal_ids);
                    }
                    // if (!empty($itinerary->city_ids)) {
                    //     $this->syncDestination($oldItinerary->id, $itinerary->city_ids);
                    // }
                    $find = true;
                    break;
                }
            }

            if (!$find) {
                $newItinerary = $this->model()->create([
                    'tour_id' => $tourId,
                    'day' => $itinerary->day,
                    'title' => $itinerary->title,
                    'content' => $itinerary->content,
                    'image' => $itinerary->image,
                ]);

                if (!empty($itinerary->meal_ids)) {
                    $this->syncMeal($newItinerary->id, $itinerary->meal_ids);
                }
            }
        }
    }

    /**
     * Lấy danh sách hành trình của tour.
     */
    public function getTourItineraries(int $tourId, string $keywords = ''): Collection
    {
        $query = $this->model()
            ->where('tour_id', $tourId)
            ->whereNull('deleted_at')
            ->orderBy('day', 'asc');
        
        if (!empty($keywords)) {
            $query->where('title', "%$keywords%", 'like');
        }

        return $query->get();
    }

    /**
     * Đồng bộ bữa ăn trong hành trình.
     */
    protected function syncMeal(int $tourItineraryId, array $mealIds): void
    {
        $meals = MealItinerary::where('itinerary_id', $tourItineraryId)->get();
        $oldMealIds = $meals->pluck('meal_id')->toArray();
        foreach ($mealIds as $mealId) {
            if (!in_array($mealId, $oldMealIds)) {
                MealItinerary::create([
                    'itinerary_id' => $tourItineraryId,
                    'meal_id' => $mealId
                ]);
            } else {
                $meals = $meals->reject(function ($item) use ($mealId) {
                    MealItinerary::where('id', $item->id)->update([
                        'deleted_at' => null
                    ]);
                    return $item->meal_id == $mealId;
                });
            }
        }

        if ($meals->isNotEmpty()) {
            MealItinerary::whereIn('meal_id', $meals->pluck('meal_id'))
                ->where('itinerary_id', $tourItineraryId)
                ->update([
                    'deleted_at' => Date::now()
                ]);
        }
    }

    /**
     * Đồng bộ điểm đến trong hành trình.
     */
    protected function syncDestination(int $tourItineraryId, array $cityIds): void
    {
        $destinations = ItineraryDestination::where('itinerary_id', $tourItineraryId)->get();
        $oldCityIds = $destinations->pluck('city_id');
        foreach ($cityIds as $cityId) {
            if (!$oldCityIds->contains($cityId)) {
                ItineraryDestination::create([
                    'itinerary_id' => $tourItineraryId,
                    'city_id' => $cityId
                ]);
            } else {
                $destinations = $destinations->filter(fn ($item) => $item->city_id == $cityId);
            }
        }

        foreach ($destinations as $destination) {
            $destination->update([
                'deleted_at' => Date::now()
            ]);
        }
    }

    /**
     * Sắp xếp itinerary tour.
     */
    public function sortItinerary(iterable $itineraryIds): bool
    {
        return DB::transaction(function () use ($itineraryIds) {
            foreach ($itineraryIds as $index => $itineraryId) {
                $this->model()->where('id', $itineraryId)->update([
                    'day' => $index + 1
                ]);
            }

            return true;
        });
    }

    /**
     * Xoá hành trình tour.
     */
    public function delete(string $id): bool
    {
        return DB::transaction(function () use ($id) {
            $model = $this->find($id);
            $deleted = $model
                ->update([
                    'deleted_at' => Date::now()
                ]);

            if ($deleted) {
                $itineraries = $this->getTourItineraries($model->tour_id);
                $this->sortItinerary($itineraries->pluck('id'));
            }

            return true;
        });
    }
}