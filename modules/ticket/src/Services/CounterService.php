<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Context\Context;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Ticket\Enums\TypeCounter;
use Vietiso\Modules\Ticket\Models\Counter;

class CounterService extends BaseService implements CounterServiceInterface
{
    protected string $model = Counter::class;

    /**
     * Check tồn tại quầy trong điểm bán
     */
    public function checkExistCounterInPlace(int $place_id, int $counter_id): bool
    {
        return $this->model()
            ->where('place_id', $place_id)
            ->where('id', $counter_id)
            ->whereNull('deleted_at')
            ->exists();
    }

    /**
     * Lấy thông tin quầy theo IP mask
     *
     */
    public function getCounterByIPMask(string $ip_mask): ?Counter
    {
        $result = $this->model()
            ->where('ip_mask', $ip_mask)
            ->whereNull('deleted_at')
            ->orderBy('created_at')
            ->first();

        return $result;
    }

    /**
     * Check trùng tên quầy trong điểm bán
     */
    public function checkExistCounterTitleInPlace(int $place_id, string $title): bool
    {
        return $this->model()
            ->where('place_id', $place_id)
            ->where('title', $title)
            ->whereNull('deleted_at')
            ->exists();
    }

    /**
     * Lấy thông tin quầy online
     */
    public function getCounterOnline(string $place_id): ?Counter
    {
        $business_id = Context::get('user.business_id');
        $result = $this->model()
            ->whereNull('deleted_at')
            ->where('is_active', 1)
            ->where('place_id', $place_id)
            ->where('business_id', $business_id)
            ->where('counter_type', TypeCounter::ONLINE->value)
            ->first();

        return $result;
    }

    /**
     * Tạo mới quầy online nếu chưa có
     */
    public function createCounterOnline(int $place_id): bool
    {
        $business_id = Context::get('user.business_id');

        // Check tồn tại quầy online
        $counter = $this->model()
            ->where('place_id', $place_id)
            ->where('business_id', $business_id)
            ->where('counter_type', TypeCounter::ONLINE->value)
            ->first();

        if (!$counter) {
            // Nếu chưa có thì tạo mới quầy online
            $this->model()->create([
                'place_id'     => $place_id,
                'business_id'  => $business_id,
                'counter_type' => TypeCounter::ONLINE->value,
                'title'        => 'Online Counter',
                'is_active'    => 1,
                'lang_id'      => 'en',
            ]);
            return true;
        }
        return false;
    }

    /**
     * Lấy tất cả quầy offline trong điểm bán.
     * 
     * @return Collection<Counter>
     */
    public function getOfflineCountersInPlace(int $place_id): Collection
    {
        return $this->model()
            ->where('place_id', $place_id)
            ->where('is_active', 1)
            ->where('counter_type', TypeCounter::OFFLINE)
            ->whereNull('deleted_at')
            ->get();
    }
}