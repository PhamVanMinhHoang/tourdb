<?php

namespace Vietiso\Modules\Booking\Enums;

enum BookingStatus: int
{
    case PENDING = 0;
    case CONFIRM = 1;
    case HOLD = 2;
    case CANCEL = 4;
    case COMPLETED = 5;

    // Lấy nhãn trạng thái theo ngôn ngữ
    public function getLabels(string $langId = 'en'): string
    {
        $labels = [
            'en' => [
                self::PENDING->value => 'Pending',
                self::CONFIRM->value => 'Confirmed',
                self::HOLD->value => 'On Hold',
                self::CANCEL->value => 'Cancelled',
                self::COMPLETED->value => 'Completed',
            ],
            'vi' => [
                self::PENDING->value => 'Chờ xác nhận',
                self::CONFIRM->value => 'Đã xác nhận',
                self::HOLD->value => 'Tạm giữ',
                self::CANCEL->value => 'Đã hủy',
                self::COMPLETED->value => 'Hoàn thành',
            ],
        ];
        return $labels[$langId][$this->value];
    }
}