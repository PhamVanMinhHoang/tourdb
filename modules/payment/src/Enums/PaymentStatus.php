<?php

namespace Vietiso\Modules\Payment\Enums;

enum PaymentStatus: int
{
    case PENDING = 0;
    case PROCESSING = 1;
    case PAID = 2;
    case FAILED = 3;
    case CANCELLED = 4;
    case REFUNDED = 5;

    // Lấy nhãn trạng thái theo ngôn ngữ
    public function getLabels(string $langId = 'en'): string
    {
        $labels = [
            'en' => [
                self::PENDING->value => 'Pending',
                self::PROCESSING->value => 'Processing',
                self::PAID->value => 'Paid',
                self::FAILED->value => 'Failed',
                self::CANCELLED->value => 'Cancelled',
                self::REFUNDED->value => 'Refunded',
            ],
            'vi' => [
                self::PENDING->value => 'Chờ xử lý',
                self::PROCESSING->value => 'Đang xử lý',
                self::PAID->value => 'Đã thanh toán',
                self::FAILED->value => 'Thất bại',
                self::CANCELLED->value => 'Đã hủy',
                self::REFUNDED->value => 'Đã hoàn tiền',
            ],
        ];
        return $labels[$langId][$this->value];
    }

    // Lấy màu sắc trạng thái
    public function getColor(): string
    {
        return match ($this) {
            self::PENDING => 'gray',
            self::PROCESSING => 'blue',
            self::PAID => '#3ECC61',
            self::FAILED => 'red',
            self::CANCELLED => 'orange',
            self::REFUNDED => '#FF0000',
        };
    }

    // Lấy màu background trạng thái
    public function getBackgroundColor(): string
    {
        return match ($this) {
            self::PENDING => '#F0F0F0',
            self::PROCESSING => '#E6F0FA',
            self::PAID => '#EAFFF4',
            self::FAILED => '#FDEAEA',
            self::CANCELLED => '#FFF4E5',
            self::REFUNDED => '#FFEDED',
        };
    }

    public static function toArray(string $langId = 'en'): array
    {
        $statuses = [];
        foreach (self::cases() as $case) {
            $statuses[] = [
                'value' => $case->value,
                'label' => $case->getLabels($langId),
                'color' => $case->getColor(),
                'bg_color' => $case->getBackgroundColor(),
            ];
        }
        return $statuses;
    }
}