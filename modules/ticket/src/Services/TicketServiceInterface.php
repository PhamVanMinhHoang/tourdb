<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Core\Date\Date;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface TicketServiceInterface extends BaseServiceInterface
{
    public function appDashTicket(int $placeId, Date $date);

    public function generateTicketCode(): string;

    public function checkTicketCodeExists(array $ticketDTO): bool;

    public function generatePdf(array $data): string;
}