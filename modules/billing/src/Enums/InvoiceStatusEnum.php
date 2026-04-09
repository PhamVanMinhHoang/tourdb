<?php

namespace Vietiso\Modules\Billing\Enums;

enum InvoiceStatusEnum: int
{
    case PENDING = 0;
    case PUBLISHED = 1;
    case FAILED = 2;

    public function getLabels(string $langId = 'en'): string
    {
        $labels = [
            'en' => [
                self::PENDING->value => 'Pending',
                self::PUBLISHED->value => 'Published',
                self::FAILED->value => 'Failed to publish',
            ],
            'vi' => [
                self::PENDING->value => 'Chờ phát hành',
                self::PUBLISHED->value => 'Đã phát hành',
                self::FAILED->value => 'Lỗi phát hành',
            ],
        ];
        return $labels[$langId][$this->value];
    }
}