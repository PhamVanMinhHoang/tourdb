<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface TicketObjectServiceInterface extends BaseServiceInterface
{
    /**
     * Lấy danh sách loại vé theo ID vé.
     *
     * @param int $ticket_id
     * @return Collection
     */
    public function getObjectsByTicketId(int $ticket_id): Collection;
}