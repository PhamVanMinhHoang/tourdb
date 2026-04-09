<?php

namespace Vietiso\Modules\Setting\Enums;

enum SubscribeNewsEnum: int
{
    case NONE = 0;        // Không nhận
    case DAILY = 1;       // Hàng ngày
    case WEEKLY = 2;      // Hàng tuần

    /**
     * Lấy tên hiển thị của enum
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::NONE => 'Không nhận',
            self::DAILY => 'Hàng ngày',
            self::WEEKLY => 'Hàng tuần',
        };
    }

    /**
     * Lấy mô tả chi tiết
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::NONE => 'Không nhận thông báo tin tức',
            self::DAILY => 'Nhận thông báo tin tức hàng ngày',
            self::WEEKLY => 'Nhận thông báo tin tức hàng tuần',
        };
    }

    /**
     * Kiểm tra có nhận thông báo hay không
     */
    public function isSubscribed(): bool
    {
        return $this !== self::NONE;
    }

    /**
     * Lấy tất cả các options cho form select
     */
    public static function getOptions(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[] = [
                'value' => $case->value,
                'label' => $case->getLabel(),
                'description' => $case->getDescription()
            ];
        }
        return $options;
    }

    /**
     * Tạo từ giá trị integer
     */
    public static function fromValue(int $value): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->value === $value) {
                return $case;
            }
        }
        return null;
    }

    /**
     * Kiểm tra giá trị có hợp lệ không
     */
    public static function isValid(int $value): bool
    {
        return self::fromValue($value) !== null;
    }

    /**
     * Lấy danh sách tất cả các giá trị
     */
    public static function getValues(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Lấy danh sách tất cả các tên
     */
    public static function getNames(): array
    {
        return array_column(self::cases(), 'name');
    }
}
