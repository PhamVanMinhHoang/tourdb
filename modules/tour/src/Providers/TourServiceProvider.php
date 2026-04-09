<?php

namespace Vietiso\Modules\Tour\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Tour\Services\FaqService;
use Vietiso\Modules\Tour\Services\FaqServiceInterface;
use Vietiso\Modules\Tour\Services\RelatedTourService;
use Vietiso\Modules\Tour\Services\RelatedTourServiceInterface;
use Vietiso\Modules\Tour\Services\TourCategoryService;
use Vietiso\Modules\Tour\Services\TourCategoryServiceInterface;
use Vietiso\Modules\Tour\Services\TourGroupService;
use Vietiso\Modules\Tour\Services\TourGroupServiceInterface;
use Vietiso\Modules\Tour\Services\TourItineraryService;
use Vietiso\Modules\Tour\Services\TourItineraryServiceInterface;
use Vietiso\Modules\Tour\Services\TourSaleDateService;
use Vietiso\Modules\Tour\Services\TourSaleDateServiceInterface;
use Vietiso\Modules\Tour\Services\TourSalePriceService;
use Vietiso\Modules\Tour\Services\TourSalePriceServiceInterface;
use Vietiso\Modules\Tour\Services\TourService;
use Vietiso\Modules\Tour\Services\TourServiceInterface;

class TourServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TourGroupServiceInterface::class, fn () => new TourGroupService);
        $this->app->singleton(RelatedTourServiceInterface::class, fn () => new RelatedTourService);
        $this->app->singleton(FaqServiceInterface::class, fn () => new FaqService);
        $this->app->singleton(TourItineraryServiceInterface::class, fn () => new TourItineraryService);
        $this->app->singleton(TourCategoryServiceInterface::class, fn () => new TourCategoryService);
        $this->app->singleton(TourSalePriceServiceInterface::class, fn () => new TourSalePriceService);

        $this->app->singleton(TourSaleDateServiceInterface::class, fn () => new TourSaleDateService(
            $this->app->get(TourSalePriceServiceInterface::class)
        ));

        $this->app->singleton(TourServiceInterface::class, fn () => new TourService(
            $this->app->get(TourItineraryServiceInterface::class)
        ));
    }
}