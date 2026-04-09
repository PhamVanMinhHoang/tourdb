<?php

namespace Vietiso\Modules\Customer\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Customer\Repositories\Implements\BusinessCustomerRepository;
use Vietiso\Modules\Customer\Repositories\Implements\CustomerRepository;
use Vietiso\Modules\Customer\Repositories\Interfaces\BusinessCustomerRepositoryInterface;
use Vietiso\Modules\Customer\Repositories\Interfaces\CustomerRepositoryInterface;
use Vietiso\Modules\Customer\Services\Implements\CustomerService;
use Vietiso\Modules\Customer\Services\Interfaces\CustomerServiceInterface;
use Vietiso\Modules\Country\Repositories\Interfaces\CountryRepositoryInterface;
use Vietiso\Modules\Province\Repositories\Interfaces\ProvinceRepositoryInterface;

class CustomerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CustomerRepositoryInterface::class, fn() => new CustomerRepository());
        $this->app->singleton(CustomerServiceInterface::class, fn() => new CustomerService(
            $this->app->get(CustomerRepositoryInterface::class),
            $this->app->get(BusinessCustomerRepositoryInterface::class),
            $this->app->get(CountryRepositoryInterface::class),
            $this->app->get(ProvinceRepositoryInterface::class),
        ));

        // Business Customer
        $this->app->singleton(BusinessCustomerRepositoryInterface::class, fn() => new BusinessCustomerRepository());
    }
}