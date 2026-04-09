<?php

namespace Vietiso\Modules\Customer\Repositories\Implements;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Hashing\Facade\Hash;
use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Customer\Enums\CustomerStatus;
use Vietiso\Modules\Customer\Models\Customer;
use Vietiso\Modules\Customer\Repositories\Interfaces\CustomerRepositoryInterface;

class CustomerRepository extends BaseService implements CustomerRepositoryInterface
{
    protected string $model = Customer::class;

    public function listByBusinessId($businessId, array $options = []): Paginator
    {
        $customersTable = $this->model()->getTable();
        $bcTable        = 'business_customers';

        $search = $options['search'] ?? null;       // Từ khóa tìm kiếm
        $priority = $options['priority'] ?? null;          // LOW|MEDIUM|HIGH|URGENT
        $limit = min(100, max(1, (int)($options['limit'] ?? 20)));
        $page = max(1, (int)($options['page'] ?? 1));

        // Chỉ cho phép sort theo các cột hợp lệ (đủ tên bảng đầy đủ)
        $allowedSorts = [
            $customersTable . '.updated_at',
            $customersTable . '.created_at',
            $customersTable . '.full_name',
            $bcTable . '.priority_level',
        ];
        $sort = in_array($options['sort'] ?? '', $allowedSorts, true)
            ? $options['sort']
            : $bcTable . '.priority_level';
        $order  = strtolower($options['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = $this->model()
            ->join($bcTable, $bcTable . '.customer_id', $customersTable . '.id')
            ->where($bcTable . '.business_id', $businessId);

        if ($search) {
            $like = '%' . trim($search) . '%';
            $query->where(function ($sub) use ($like, $customersTable) {
                $sub->where($customersTable . '.full_name', $like, 'like')
                    ->orWhere($customersTable . '.phone', $like, 'like')
                    ->orWhere($customersTable . '.email', $like, 'like');
            });
        };

        if ($priority) {
            $query->where($bcTable . '.priority_level', $priority);
        }
        $query->orderBy($sort, $order)->select(
            $customersTable . '.*',
            $bcTable . '.priority_level',
        );

        return $query->paginate($limit, $page);
    }

    public function create(iterable $data): Model
    {
        $customer = $this->model()->create($data);
        return $customer;
    }

    /**
     * Hiển thị chi tiết của 1 customer
     */
    public function detail(int $id, int $businessId): array
    {
        $query = DB::query()->table('customers as customer')
            ->join('business_customers as bc', 'bc.customer_id', 'customer.id')
            ->where('customer.id', $id)
            ->where('bc.business_id', $businessId)
            ->select(
                'customer.*',
                'bc.priority_level',
            );
        return $query->first();
    }

    /**
     * Update thông tin của 1 customer
     */
    public function updateCustomer(int $id, array $data): Model
    {
        $customer = $this->model()->findOrFail($id);
        $customer->update($data);
        return $customer;
    }

    /**
     * Check tồn tại email trong customer
     */
    public function checkExistEmail(string $email): bool
    {
        return $this->model()
            ->where('email', $email)
            ->where('status', 1)
            ->exists();
    }

    /**
     * Lấy thông tin 1 bản ghi trong customer
     */
    public function getOneByEmail(string $email, CustomerStatus $status = CustomerStatus::ACTIVE): ?Customer
    {
        return $this->model()
            ->where('email', $email)
            ->where('status', $status)
            ->first();
    }

    public function login(string $email, string $password): ?Customer
    {
        $customer = $this->model()
            ->where('email', $email)
            ->where('status', CustomerStatus::ACTIVE)
            ->first();
        
        if (!empty($customer) && Hash::check($password, $customer->password)) {
            return $customer;
        }

        return null;
    }
}
