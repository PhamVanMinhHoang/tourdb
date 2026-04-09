<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Ticket\Models\Ticket;
use Vietiso\Modules\Ticket\Models\TicketObject;

class TicketObjectService extends BaseService implements TicketObjectServiceInterface
{
    protected string $model = TicketObject::class;

    /**
     * Lấy danh sách đối tượng vé theo ID vé.
     *
     * @param int $ticket_id
     * @return Collection
     */
    public function getObjectsByTicketId(int $ticket_id): Collection
    {
        return $this->model()->select(
            'place_objects.id as place_id',
            'place_objects.title',
            'place_objects.description',
            'place_objects.image',
            'place_objects.order_no',
            'place_objects.is_default',
            'place_objects.lang_id',
        )
            ->where('ticket_id', $ticket_id, '=')
            ->join('place_objects', 'place_objects.id', 'place_object_id', '=')
            ->orderBy('place_objects.order_no', 'desc')
            ->get();
    }
}