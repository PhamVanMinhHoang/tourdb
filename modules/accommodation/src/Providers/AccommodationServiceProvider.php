<?php

namespace Vietiso\Modules\Accommodation\Providers;

use Vietiso\Core\Container\ServiceProvider;

use Vietiso\Modules\Accommodation\Repositories\Implements\AccommodationSocialRepository;
use Vietiso\Modules\Accommodation\Repositories\Implements\MediaLinkRepository;
use Vietiso\Modules\Accommodation\Repositories\Implements\SocialMediaTypeRepository;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\AccommodationRepositoryInterface;
use Vietiso\Modules\Accommodation\Repositories\Implements\AccommodationRepository;
use Vietiso\Modules\Accommodation\Repositories\Implements\MediaRepository;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\AccommodationSocialRepositoryInterface;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\MediaLinkRepositoryInterface;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\MediaRepositoryInterface;

use Vietiso\Modules\Accommodation\Repositories\Interfaces\SocialMediaTypeRepositoryInterface;
use Vietiso\Modules\Accommodation\Services\Implements\AccommodationService;
use Vietiso\Modules\Accommodation\Services\Implements\AccommodationSocialService;
use Vietiso\Modules\Accommodation\Services\Implements\MediaLinkService;
use Vietiso\Modules\Accommodation\Services\Implements\MediaService;
use Vietiso\Modules\Accommodation\Services\Interfaces\AccommodationServiceInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\AccommodationSocialServiceInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\MediaLinkServiceInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\MediaServiceInterface;
use Vietiso\Modules\Country\Repositories\Interfaces\CountryRepositoryInterface;
use Vietiso\Modules\Province\Repositories\Interfaces\ProvinceRepositoryInterface;
use Vietiso\Modules\Ward\Repositories\Interfaces\WardRepositoryInterface;


class AccommodationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AccommodationRepositoryInterface::class, fn() => new AccommodationRepository());
        $this->app->singleton(MediaRepositoryInterface::class, fn() => new MediaRepository());
        $this->app->singleton(MediaLinkRepositoryInterface::class, fn() => new MediaLinkRepository());
        $this->app->singleton(AccommodationSocialRepositoryInterface::class, fn() => new AccommodationSocialRepository());
        $this->app->singleton(SocialMediaTypeRepositoryInterface::class, fn() => new SocialMediaTypeRepository());

        // Service bindings
        $this->app->singleton(MediaServiceInterface::class, fn() => new MediaService(
            $this->app->get(MediaRepositoryInterface::class),
        ));
        $this->app->singleton(AccommodationServiceInterface::class, fn() => new AccommodationService(
            $this->app->get(MediaServiceInterface::class),
            $this->app->get(AccommodationRepositoryInterface::class),
            $this->app->get(ProvinceRepositoryInterface::class),
            $this->app->get(MediaLinkServiceInterface::class),
            $this->app->get(AccommodationSocialServiceInterface::class),
            $this->app->get(WardRepositoryInterface::class)
        ));
        $this->app->singleton(MediaLinkServiceInterface::class, fn() => new MediaLinkService(
            $this->app->get(MediaLinkRepositoryInterface::class)
        ));

        $this->app->singleton(AccommodationSocialServiceInterface::class, fn() => new AccommodationSocialService(
            $this->app->get(AccommodationSocialRepositoryInterface::class),
            $this->app->get(SocialMediaTypeRepositoryInterface::class)
        ));
    }
}