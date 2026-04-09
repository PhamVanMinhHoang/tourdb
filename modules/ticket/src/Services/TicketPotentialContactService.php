<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Ticket\Models\TicketPotentialContact;

class TicketPotentialContactService extends BaseService implements TicketPotentialContactServiceInterface
{
    protected string $model = TicketPotentialContact::class;

    /**
     * Lấy danh sách ID người bán vé
     *
     * @param iterable $ticket_ids
     * @return Collection
     */
    public function getListPotentialContactIdByIds(iterable $ticket_ids): Collection
    {
        return $this->model()->select(
            'ticket_id',
            'potential_contact_id'
        )
            ->whereIn('ticket_id', $ticket_ids)
            ->get();
    }

    /**
     * Lấy danh sách ID người bán vé
     *
     * @param int $ticket_id
     * @return Collection
     */
    public function getListPotentialContactIdById(int $ticket_id): Collection
    {
        return $this->model()->select(
            'ticket_id',
            'potential_contact_id'
        )
            ->where('ticket_id', $ticket_id)
            ->get();
    }

    /**
     * Lấy danh sách vé theo ID staff
     *
     * @param int $potential_contact_id
     * @return Collection
     */
    public function getListTicketByPotentialContactId(int $potential_contact_id): Collection
    {
        return $this->model()
            ->select(
                'potential_contact_id',
                'ticket_id',
            )
            ->where('potential_contact_id', $potential_contact_id)
            ->get();
    }
}
