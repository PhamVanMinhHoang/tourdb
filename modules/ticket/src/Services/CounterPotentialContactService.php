<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Ticket\Models\CounterPotentialContact;

class CounterPotentialContactService extends BaseService implements CounterPotentialContactServiceInterface
{
    protected string $model = CounterPotentialContact::class;

    /**
     * Check tồn tại người bán trong quầy.
     */
    public function checkStaffInCounter(int $potential_contact_id, int $counter_id): bool
    {
        return $this->model()
            ->where('potential_contact_id', $potential_contact_id)
            ->where('counter_id', $counter_id)
            ->exists();
    }
}
