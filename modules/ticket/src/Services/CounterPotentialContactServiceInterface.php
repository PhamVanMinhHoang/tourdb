<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface CounterPotentialContactServiceInterface extends BaseServiceInterface
{
    /**
     * Check tồn tại người bán trong quầy 
     *
     * @param int $potential_contact_id
     * @param int $counter_id
     * @return bool
     */
    public function checkStaffInCounter(int $potential_contact_id, int $counter_id): bool;
}
