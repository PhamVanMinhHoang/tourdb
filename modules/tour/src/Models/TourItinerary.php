<?php

namespace Vietiso\Modules\Tour\Models;

use Vietiso\Core\App;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Casts\ImageCast;
use Vietiso\Modules\Common\Services\CityServiceInterface;
use Vietiso\Modules\Tour\Enums\Meal;

class TourItinerary extends Model
{
    protected string $table = 'tour_itineraries';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'tour_id' => AsString::class,
        'image' => ImageCast::class
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    public function withMeals(): static
    {
        $mealIds = ItineraryMeal::where('itinerary_id', $this->getKey())
            ->whereNull('deleted_at')
            ->get()
            ->pluck('meal_id');
        
        $meals = [];
        foreach (Meal::cases() as $meal) {
            $item = [
                'value' => $meal->value,
                'label' => $meal->getTitle(),
                'checked' => false,
            ];
            if ($mealIds->contains($meal->value)) {
                $item['checked'] = true;
            }
            $meals[] = $item;
        }
        
        $this->meals = $meals;
        return $this;
    }

    public function withDestinations(string $langId = 'en'): static
    {
        $destinations = ItineraryDestination::where('itinerary_id', $this->getKey())
            ->whereNull('deleted_at')
            ->get();

        $cityIds = $destinations->pluck('city_id');
        $cities = App::service(CityServiceInterface::class)->getCities();
        $this->destinations = [];
        if ($cities->isNotEmpty()) {
            $this->destinations = $cities->map(function ($city) use ($langId, $cityIds) {
                return [
                    'value' => $city['city_id'],
                    'label' => $langId == 'vi' ? $city['title'] : $city['title_en'],
                    'selected' => $cityIds->contains($city['city_id']),
                ];
            });
        }
        
        return $this;
    }
}