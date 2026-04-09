<?php

namespace Vietiso\Modules\Customer\Services\Implements;

use DateTimeImmutable;
use Lcobucci\JWT\JwtFacade;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token\Builder;
use Vietiso\Modules\Customer\Repositories\Interfaces\BusinessCustomerRepositoryInterface;
use Vietiso\Modules\Customer\Repositories\Interfaces\CustomerRepositoryInterface;
use Vietiso\Modules\Province\Repositories\Interfaces\ProvinceRepositoryInterface;
use Vietiso\Modules\Country\Repositories\Interfaces\CountryRepositoryInterface;
use Vietiso\Modules\Customer\Services\Interfaces\CustomerServiceInterface;
use Vietiso\Modules\Customer\DTOs\RegisterCustomerDTO;
use Vietiso\Modules\Customer\Enums\CustomerStatus;
use Vietiso\Modules\Customer\Models\Customer;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Support\Str;

class CustomerService implements CustomerServiceInterface
{
    public function __construct(
        protected CustomerRepositoryInterface $repository,
        protected BusinessCustomerRepositoryInterface $businessCustomerRepository,
        protected CountryRepositoryInterface $countryRepository,
        protected ProvinceRepositoryInterface $provinceRepository
    ) {}

    public function getByBusinessId(array $options = [])
    {
        $businessId = Context::get('user.business_id');
        return $this->repository->listByBusinessId($businessId, $options);
    }

    public function getCustomerDetail(int $customerId): array
    {
        $businessId = Context::get('user.business_id');
        $customer = $this->repository->detail($customerId, $businessId);
        // Lấy thông tin quốc gia từ country_id
        $countryCode = $this->countryRepository->getCountryById($customer['country_id'])['code'] ?? null;
        $customer['country_code'] = $countryCode;
        // Lấy thông tin tỉnh thành từ province_id
        if (isset($customer['province_id'])) {
            $province = $this->provinceRepository->getProvinceById($customer['province_id']);
            $customer['province_code'] = $province['code'] ?? null;
        } else {
            $customer['province_code'] = null;
        }

        return $customer;
    }

    public function createCustomer(array $data, array $pivotAttrs = [])
    {
        // Lấy country_id và province_id từ mã quốc gia và tỉnh thành
        $data       = $this->getArr($data);
        $businessId = Context::get('user.business_id');

        return DB::transaction(function () use ($businessId, $data, $pivotAttrs) {
            $customer = $this->repository->create($data);
            $customerId = $customer->id;
            $email = $customer->email;
            $name = $customer->full_name;
            $this->businessCustomerRepository->attach($customerId, $businessId, $pivotAttrs);

            return [
                'customerId' => $customerId,
                'email' => $email,
                'name' => $name,
            ];
        });
    }

    /**
     * Cấp nhật thông tin khách hàng
     */
    public function updateCustomer(int $customerId, array $data, $pivotAttrs): array
    {
        $businessId = Context::get('user.business_id');
        // Lấy country_id và province_id từ mã quốc gia và tỉnh thành
        $data = $this->getArr($data);

        return DB::transaction(function () use ($customerId, $data, $pivotAttrs, $businessId) {
            $customer = $this->repository->update($customerId, $data);
            if (!$customer) {
                throw new \Exception('Cập nhật thông tin khách hàng không thành công.');
            }

            $this->businessCustomerRepository->update($customerId, $businessId, [
                $pivotAttrs
            ]);
            return [
                'customerId' => $customerId,
            ];
        });
    }

    public function getArr(array $data): array
    {
        if (isset($data['country_code'])) {
            $country = $this->countryRepository->getCountryByCode($data['country_code']) ?? [];
            $data['country_id'] = $country['id'] ?? null;
        }
        if (isset($data['province_code'])) {
            $province = $this->provinceRepository->getProvinceByCode($data['province_code']) ?? [];
            $data['province_id'] = $province['id'] ?? null;
        }

        // Loại bỏ các trường không cần thiết
        unset($data['country_code'], $data['province_code']);
        return $data;
    }

    public function checkExistEmail(string $email): bool
    {
        return $this->repository->checkExistEmail($email);
    }

    public function registerCustomer(RegisterCustomerDTO $registerCustomerDTO): ?Customer
    {
        $customer = $this->repository->getOneByEmail(
            $registerCustomerDTO->email,
            CustomerStatus::INACTIVE
        );
        if ($customer) {
            $customer->update([
                ...$registerCustomerDTO->toArray(),
                'status' => CustomerStatus::ACTIVE,
            ]);
            return $customer;
        }

        $customer = $this->repository->create([
            ...$registerCustomerDTO->toArray(),
            'status' => CustomerStatus::ACTIVE,
        ]);
        return $customer;
    }

    public function login(string $email, string $password): ?Customer
    {
        $customer = $this->repository->login($email, $password);

        if ($customer) {
            $customer->token = $this->createJwtToken($customer);
            $customer->refresh_token = $this->createJwtToken($customer, true);
        }
        return $customer;
    }

    protected function createJwtToken(Customer $customer, bool $isRefreshToken = false): string
    {
        $key = InMemory::base64Encoded(env('JWT_SECRET'));

        $token = (new JwtFacade())->issue(
            new Sha256(),
            $key,
            static fn(Builder $builder, DateTimeImmutable $issuedAt): Builder => $builder
                ->issuedBy(config('app.url'))
                ->permittedFor(config('app.url'))
                ->expiresAt($isRefreshToken ? $issuedAt->modify('+30 days') : $issuedAt->modify('+8 hours'))
                ->identifiedBy(Str::uuid())
                ->withClaim('id', $customer->id)
        );

        return $token->toString();
    }
}