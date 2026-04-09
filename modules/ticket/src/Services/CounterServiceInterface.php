<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Ticket\Models\Counter;

interface CounterServiceInterface extends BaseServiceInterface
{
    /**
     * Check tồn tại quầy trong điểm bán 
     */
    public function checkExistCounterInPlace(int $place_id, int $counter_id): bool;

    /**
     * Lấy thông tin quầy theo IP mask
     */
    public function getCounterByIPMask(string $ip_mask): ?Counter;

    /**
     * Check trùng tên quầy trong điểm bán
     */
    public function checkExistCounterTitleInPlace(int $place_id, string $title): bool;

    /**
     * Lấy thông tin quầy online
     */
    public function getCounterOnline(string $place_id): ?Counter;

    /**
     * Tạo mới quầy online nếu chưa có
     */
    public function createCounterOnline(int $place_id): bool;

    /**
     * Lấy tất cả quầy offline trong điểm bán.
     * 
     * @return Collection<Counter>
     */
    public function getOfflineCountersInPlace(int $place_id): Collection;
}