<?php

namespace Vietiso\Modules\Customer\Repositories\Implements;

use Vietiso\Modules\Customer\Repositories\Interfaces\BusinessCustomerRepositoryInterface;
use Vietiso\Modules\Customer\Models\BusinessCustomer;
use Vietiso\Core\Database\Model\Model;

class BusinessCustomerRepository implements BusinessCustomerRepositoryInterface
{
    protected string $model = BusinessCustomer::class;

    protected function model(): Model
    {
        $model = $this->model;
        return new $model();
    }

    public function attach(int $customerId, int $businessId, array $attrs = []): int
    {
        return $this->model()->insertOrIgnore([
                'customer_id' => $customerId,
                'business_id' => $businessId,
            ] + $attrs + [
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * Cập nhật thông tin khách hàng trong doanh nghiệp
     */
    public function update(int $customerId, int $businessId, array $attrs = []): int
    {
        $data = [
            'updated_at' => date('Y-m-d H:i:s'),
        ] + $attrs;

        return $this->model()
            ->where('customer_id', $customerId)
            ->where('business_id', $businessId)
            ->update($data);
    }

    public function detach(int $customerId, int $businessId): void
    {
        $this->model()
            ->where('customer_id', $customerId)
            ->where('business_id', $businessId)
            ->delete();
    }
}