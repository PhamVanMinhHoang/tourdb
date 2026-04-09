<?php

namespace Vietiso\Modules\Tour\Enums;

use Vietiso\Core\Support\EnumUtil;

enum TourType: int
{
    use EnumUtil;

    case DAILY = 0;
    case MULTI_DAY = 1;
    case PRIVATE = 2;
    case GROUP = 3;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::DAILY->value => 'Daily tour',
                self::MULTI_DAY->value => 'Multi-day tour',
                self::PRIVATE->value => 'Private tour',
                self::GROUP->value => 'Group Tour',
            ],
            'vi' => [
                self::DAILY->value => 'Daily tour',
                self::MULTI_DAY->value => 'Multi-day tour',
                self::PRIVATE->value => 'Private tour',
                self::GROUP->value => 'Group Tour',
            ],
        ];
        return $title[$langId][$this->value];
    }

    public function getDescription(TourType $tourType, string $langId = 'en'): string
    {
        $description = [
            'en' => [
                self::DAILY => 'Bất kỳ loại tour du lịch ngắn ngày nào, ví dụ như tham quan thành phố đi bộ, tham quan bằng xe buýt, đi xe đạp có hướng dẫn viên, hành trình tham quan, tham quan bằng thuyền kayak có hướng dẫn viên, v.v.',
                self::MULTI_DAY => 'Các chuyến tham quan dài hơn kéo dài trong nhiều ngày. Ví dụ như đi bộ đường dài thám hiểm và du ngoạn.',
                self::PRIVATE => 'Các chuyến tham quan chỉ chấp nhận một lượt đặt trước cho mỗi thời điểm có sẵn, ví dụ như tour đi bộ riêng, hoặc tổ chức cho 1 gia đình hay nhóm nhỏ.',
                self::GROUP => 'Tổ chức tạo ra những tour có quy mô đoàn, bán seri gom khách từ các nguồn như Đại lý lữ hành, đơn vị & cá nhân bán vé du lịch.',
            ],
            'vi' => [
                self::DAILY => 'Bất kỳ loại tour du lịch ngắn ngày nào, ví dụ như tham quan thành phố đi bộ, tham quan bằng xe buýt, đi xe đạp có hướng dẫn viên, hành trình tham quan, tham quan bằng thuyền kayak có hướng dẫn viên, v.v.',
                self::MULTI_DAY => 'Các chuyến tham quan dài hơn kéo dài trong nhiều ngày. Ví dụ như đi bộ đường dài thám hiểm và du ngoạn.',
                self::PRIVATE => 'Các chuyến tham quan chỉ chấp nhận một lượt đặt trước cho mỗi thời điểm có sẵn, ví dụ như tour đi bộ riêng, hoặc tổ chức cho 1 gia đình hay nhóm nhỏ.',
                self::GROUP => 'Tổ chức tạo ra những tour có quy mô đoàn, bán seri gom khách từ các nguồn như Đại lý lữ hành, đơn vị & cá nhân bán vé du lịch.',
            ],
        ];
        return $description[$langId][$tourType->value];
    }
}
