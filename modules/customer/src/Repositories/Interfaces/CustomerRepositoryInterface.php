<?php

namespace Vietiso\Modules\Customer\Repositories\Interfaces;

use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Customer\Models\Customer;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Modules\Customer\Enums\CustomerStatus;

interface CustomerRepositoryInterface extends BaseServiceInterface
{
    public function listByBusinessId($businessId, array $options = []);
    public function detail(int $id, int $businessId): array;

    public function create(iterable $data): Model;

    /*
     * Update customer information.
     */
    public function updateCustomer(int $id, array $data): Model;

    /**
     * Check tồn tại email trong customer
     */
    public function checkExistEmail(string $email): bool;

    /**
     * Lấy thông tin 1 bản ghi trong customer
     */
    public function getOneByEmail(string $email, CustomerStatus $status = CustomerStatus::ACTIVE): ?Customer;

    public function login(string $email, string $password): ?Customer;
}
