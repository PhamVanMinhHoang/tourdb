<?php

namespace Vietiso\Modules\Tour\Models;

use Vietiso\Core\App;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Casts\AsBoolean;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Casts\ImageCast;
use Vietiso\Modules\Common\Casts\PriceCast;
use Vietiso\Modules\Tour\Enums\DepartureType;
use Vietiso\Modules\Tour\Enums\FinalPaymentTime;
use Vietiso\Modules\Tour\Enums\Meal;
use Vietiso\Modules\Tour\Enums\TourClassification;
use Vietiso\Modules\Tour\Enums\TourType;
use Vietiso\Modules\Tour\Enums\VehicleType;
use Vietiso\Modules\Tour\Services\TourCategoryServiceInterface;
use Vietiso\Modules\Tour\Services\TourItineraryServiceInterface;
use Vietiso\Modules\Tour\Services\TourSalePriceServiceInterface;

class Tour extends Model
{
    protected string $table = 'tours';

    protected ?string $primaryKey = 'id';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'image' => ImageCast::class,
        'has_departure_date' => AsBoolean::class,
        'price_single_room' => PriceCast::class
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event(Event::CREATING)]
    public static function createTour(Model $model)
    {
        if (empty($model->business_id)) {
            $user = Context::get('user');
            $business_id = $user['business_id'];
            $model->business_id = $business_id;
        }

        if (empty($model->created_user_id)) {
            $user = Context::get('user');
            $created_user_id = $user['user_id'];
            $model->created_user_id = $created_user_id;
        }
    }

    #[Event(Event::UPDATING)]
    public static function updateTour(Model $model)
    {
        if (!empty($model->title)) {
            $model->deleted_at = null;
        }
    }

    public function withTourTypes(): static
    {
        $tour_types = [];
        foreach (TourType::cases() as $tourType) {
            $tour_types[] = [
                'id' => $tourType->value,
                'label' => $tourType->getTitle($this->lang_id)
            ];
        }
        $this->tour_types = $tour_types;
        return $this;
    }

    public function withAttributeValue(): static
    {
        $id = $this->getKey();
        $values = DB::query()
            ->table('tour_attribute_value')
            ->where('tour_id', $id)
            ->whereNull('deleted_at')
            ->get();

        $attributeValueIds = $values->pluck('tour_attribute_id');
        $attributes = DB::query()
            ->table('tour_attributes')
            ->whereIn('id', $attributeValueIds)
            ->whereNull('deleted_at')
            ->get();

        foreach ($attributes as $attribute) {
            foreach ($values as $value) {
                if ($attribute['id'] == $value['tour_attribute_id']) {
                    $this->{$attribute['name']} = $value['value'];
                    break;
                }
            }
        }

        return $this;
    }

    public function withFAQs(string $keywords = ''): static
    {
        $faqs = Faq::where('tour_id', $this->getKey())
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query->whereIdOrQuestion("%$keywords%", 'like'))
            ->get();
        $this->faqs = $faqs;
        return $this;
    }

    public function withItineraries(string $keywords = ''): static
    {
        $itineraryService = App::service(TourItineraryServiceInterface::class);
        $itineraries = $itineraryService->getTourItineraries($this->getKey(), $keywords);
        
        $this->itineraries = $itineraries;
        if ($itineraries->isNotEmpty()) {
            $meals = MealItinerary::whereIn('itinerary_id', $itineraries->pluck('id'))
                ->whereNull('deleted_at')
                ->get();
            $meals = $meals->groupBy('itinerary_id');
            $this->itineraries = $itineraries->map(function ($itinerary) use ($meals) {
                $itineraryMeals = [];
                foreach (Meal::cases() as $case) {
                    $itineraryMeals[] = [
                        'meal_id' => $case->value,
                        'label' => $case->getTitle(),
                        'checked' => !empty($meals[$itinerary->id])
                            && $meals[$itinerary->id]->contains('meal_id', $case->value)
                            && $meals[$itinerary->id]->contains('itinerary_id', $itinerary->id)
                    ];
                }

                $itinerary->meals = $itineraryMeals;
                return $itinerary;
            });
        }

        return $this;
    }

    public function withRelatedTours(): static
    {
        $relatedTours = RelatedTour::where(function ($query) {
                $query->where('from_tour_id', $this->getKey())
                ->orWhere('to_tour_id', $this->getKey());
            })
            ->whereNull('deleted_at')
            ->get();
        
        $listFromTourIds = $relatedTours->pluck('from_tour_id');
        $listToTourIds = $relatedTours->pluck('to_tour_id');
        $tourIds = $listFromTourIds->merge($listToTourIds)->unique();
        $this->related_tours = Tour::whereIn('id', $tourIds)
            ->where('id', $this->getKey(), '!=')
            ->get();

        $this->related_tours = $this->related_tours->map(function ($tour) use ($relatedTours) {
            foreach ($relatedTours as $relatedTour) {
                if ($tour->id == $relatedTour->from_tour_id || $tour->id == $relatedTour->to_tour_id) {
                    $tour->related_tour_id = $relatedTour->id;
                    break;
                }
            }

            return $tour;
        });
        return $this;
    }

    public function withGalleries(): static
    {
        $this->galleries = TourGallery::where('tour_id', $this->getKey())
            ->whereNull('deleted_at')
            ->get();

        return $this;
    }

    public function withGroups(): static
    {
        $this->groups = TourGroup::where('tour_id', $this->getKey())
            ->whereNull('deleted_at')
            ->get();
        return $this;
    }

    public function withTourCategories(string $langId): static
    {
        $this->tour_categories = App::service(TourCategoryServiceInterface::class)
            ->getTourCategoriesWithSelected($this->getKey(), $langId);
        return $this;
    }

    public function withPricesForGroups(): static
    {
        $this->sale_prices = App::service(TourSalePriceServiceInterface::class)
            ->getDefaultPricesForGroups($this->getKey());

        return $this;
    }

    public function withDepartureTypes(): static
    {
        $this->departure_types = DepartureType::toArray($this->lang_id);
        return $this;
    }

    public function withFinalPaymentTimes(): static
    {
        $this->final_payment_times = FinalPaymentTime::toArray($this->lang_id);
        return $this;
    }

    public function withVehicleTypes(): static
    {
        $this->vehicle_types = VehicleType::toArray($this->lang_id);
        return $this;
    }

    public function withAirlines(): static
    {
        $this->airlines = Airline::whereNull('deleted_at')->get();
        return $this;
    }

    public function withClassification(): static
    {
        $this->classification = TourClassification::toArray($this->lang_id);
        return $this;
    }
}