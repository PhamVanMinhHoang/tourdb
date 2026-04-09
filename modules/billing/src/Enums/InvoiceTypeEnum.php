<?php

namespace Vietiso\Modules\Billing\Enums;

enum InvoiceTypeEnum : int
{
    case NORMAL = 1;
    case TICKET = 2;

    public function getLabels(string $langId = 'en'): string
    {
        $labels = [
            'en' => [
                self::NORMAL->value => 'Hóa đơn',
                self::TICKET->value => 'Vé',
            ],
            'vi' => [
                self::NORMAL->value => 'Hóa đơn',
                self::TICKET->value => 'Vé',
            ],
        ];
        return $labels[$langId][$this->value];
    }

}
