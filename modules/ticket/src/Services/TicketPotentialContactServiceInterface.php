<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface TicketPotentialContactServiceInterface extends BaseServiceInterface
{
    /**
     * Lấy danh sách ID người bán vé theo nhiều vé
     *
     * @param iterable $ticket_ids
     * @return Collection
     */
    public function getListPotentialContactIdByIds(iterable $ticket_ids): Collection;

    /**
     * Lấy danh sách ID người bán vé theo 1 vé
     *
     * @param int $ticket_id
     * @return Collection
     */
    public function getListPotentialContactIdById(int $ticket_id): Collection;

    /**
     * Lấy danh sách vé theo ID staff
     *
     * @param int $potential_contact_id
     * @return Collection
     */
    public function getListTicketByPotentialContactId(int $potential_contact_id): Collection;
}
