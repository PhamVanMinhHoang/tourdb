<?php

namespace Vietiso\Modules\Booking\Enums;

enum OverallUsageStatusEnum: int
{
    case UNUSED = 0;
    case USED = 1;
    case INUSE = 2;

    // Trả về label của trạng thái sử dụng theo ngôn ngữ
    public function getLabels(string $lang_id): string
    {
        return match ($this) {
            OverallUsageStatusEnum::UNUSED => $lang_id == 'vi' ? 'Chưa sử dụng' : 'Unused',
            OverallUsageStatusEnum::USED => $lang_id == 'vi' ? 'Đã sử dụng' : 'Used',
            OverallUsageStatusEnum::INUSE => $lang_id == 'vi' ? 'Đang sử dụng' : 'In use',
        };
    }

    // Trả về màu của trạng thái sử dụng
    public function getColor(): string
    {
        return match ($this) {
            OverallUsageStatusEnum::UNUSED  => '#6A47AF',
            OverallUsageStatusEnum::USED    => '#3ECC61',
            OverallUsageStatusEnum::INUSE   => '#0000FF',
        };
    }

    public static function toArray(string $langId = 'en', ?int $value = null): array
    {
        // Nếu truyền value, trả về 1 item
        if ($value !== null) {
            $case = static::tryFrom($value);
            if ($case) {
                return [
                    'value' => $case->value,
                    'title' => $case->getLabels($langId),
                    'color' => $case->getColor(),
                ];
            }
            return [];
        }
        // Nếu không truyền value, trả về tất cả
        $all = [];
        foreach (static::cases() as $item) {
            $all[] = [
                'value' => $item->value,
                'title' => $item->getLabels($langId),
                'color' => $item->getColor(),
            ];
        }
        return $all;
    }
}