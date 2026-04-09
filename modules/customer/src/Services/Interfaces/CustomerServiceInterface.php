<?php

namespace Vietiso\Modules\Customer\Services\Interfaces;

use Vietiso\Modules\Customer\DTOs\RegisterCustomerDTO;
use Vietiso\Modules\Customer\Models\Customer;

interface CustomerServiceInterface
{
    public function getByBusinessId(array $options = []);

    public function getCustomerDetail(int $customerId);
    
    public function createCustomer(array $data, array $pivotAttrs = []);

    public function checkExistEmail(string $email): bool;

    public function registerCustomer(RegisterCustomerDTO $registerCustomerDTO): ?Customer;

    public function updateCustomer(int $customerId, array $data, $pivotAttrs): array;

    public function login(string $email, string $password): ?Customer;
}
