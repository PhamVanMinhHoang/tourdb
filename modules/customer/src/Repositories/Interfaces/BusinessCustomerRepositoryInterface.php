<?php

namespace Vietiso\Modules\Customer\Repositories\Interfaces;

use Throwable;

interface BusinessCustomerRepositoryInterface
{
    public function attach(int $customerId, int $businessId, array $attrs = []);

    /**
     * Cập nhật thông tin khách hàng trong doanh nghiệp
     */
    public function update(int $customerId, int $businessId, array $attrs = []): int;

    public function detach(int $customerId, int $businessId);
}