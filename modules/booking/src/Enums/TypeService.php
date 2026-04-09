<?php

namespace Vietiso\Modules\Booking\Enums;

enum TypeService: int
{
    case TOUR = 0;
    case HOTEL = 1;
    case CAR = 2;
    case RESTAURANT = 3;
    case CRUISE = 4;
    case GUIDE = 5;
    case AIR = 6;
    case OTHER = 7;
    case LAND_TOUR = 8;
    case BOAT = 9;
    case VISA = 10;
    case TICKET = 11;
    case BUS = 12;
    case TRAIN = 13;
    case VOUCHER = 14;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::TOUR->value => 'Tour',
                self::HOTEL->value => 'Hotel',
                self::CAR->value => 'Car',
                self::RESTAURANT->value => 'Restaurant',
                self::CRUISE->value => 'Cruise',
                self::GUIDE->value => 'Guide',
                self::AIR->value => 'Air',
                self::OTHER->value => 'Other service',
                self::LAND_TOUR->value => 'Land tour',
                self::BOAT->value => 'Boat',
                self::VISA->value => 'Visa',
                self::TICKET->value => 'Landscape',
                self::BUS->value => 'Bus',
                self::TRAIN->value => 'Train',
                self::VOUCHER->value => 'Voucher',
            ],
            'vi' => [
                self::TOUR->value => 'Tour',
                self::HOTEL->value => 'Khách sạn',
                self::CAR->value => 'Xê ôtô',
                self::RESTAURANT->value => 'Nhà hàng',
                self::CRUISE->value => 'Cruise',
                self::GUIDE->value => 'Hướng dẫn viên',
                self::AIR->value => 'Vé máy bay',
                self::OTHER->value => 'Dịch vụ khác',
                self::LAND_TOUR->value => 'Land tour',
                self::BOAT->value => 'Thuyền',
                self::VISA->value => 'Dịch vụ Visa',
                self::TICKET->value => 'Vé thắng cảnh',
                self::BUS->value => 'Bus',
                self::TRAIN->value => 'Train',
                self::VOUCHER->value => 'Voucher',
            ],
        ];
        return $title[$langId][$this->value];
    }

    public function getColor(): string
    {
        $colors = [
            self::TOUR->value => 'rgb(15, 148, 236)',
            self::HOTEL->value => 'rgb(255, 176, 16)',
            self::CAR->value => 'rgb(0, 230, 233)',
            self::RESTAURANT->value => 'rgb(255, 0, 0)',
            self::CRUISE->value => 'rgb(0, 209, 156)',
            self::GUIDE->value => 'rgb(88, 208, 48)',
            self::AIR->value => 'rgb(88, 208, 48)',
            self::OTHER->value => 'rgb(255, 90, 1)',
            self::LAND_TOUR->value => 'rgb(192, 20, 5)',
            self::BOAT->value => 'rgb(208, 57, 132)',
            self::VISA->value => 'rgb(208, 57, 132)',
            self::TICKET->value => 'rgb(86, 128, 241)',
            self::BUS->value => 'rgb(108, 93, 213)',
            self::TRAIN->value => 'rgb(177, 90, 217)',
            self::VOUCHER->value => 'rgb(0, 209, 94)',
        ];
        return $colors[$this->value];
    }

    public static function toArray(string $langId): array
    {
        $results = [];
        foreach (static::cases() as $item) {
            $results[] = [
                'value' => $item->value,
                'label' => $item->getTitle($langId),
                'color' => $item->getColor(),
            ];
        }

        return $results;
    }
}