<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\Date\Date as CoreDate;
use Vietiso\Core\ValidatedDTO\Rules\Custom;
use Vietiso\Core\ValidatedDTO\Rules\Date;
use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Min;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeAssociativeArray;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\Url;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Tour\Enums\VehicleType;
use Vietiso\Modules\Common\Models\Airline;
use Vietiso\Modules\Tour\Models\Tour;

class SaleDateDTO extends ValidatedDTO
{
    #[Required()]
    #[Date('Y-m-d')]
    public $sale_date;

    #[Nullable]
    #[TypeAssociativeArray(RangeDate::class)]
    public $range_date;

    #[Required()]
    #[Exists(Tour::class, 'id')]
    public $tour_id;

    #[Nullable]
    #[TypeList()]
    public $weekdays;

    #[Required]
    #[TypeEnum(VehicleType::class)]
    public $vehicle_type;

    #[Nullable]
    #[Exists(Airline::class, 'code')]
    public $airline_code;

    #[Nullable]
    #[TypeString]
    public $aircraft_code;

    #[Nullable]
    #[Date('H:i')]
    public $departure_time;

    #[Nullable]
    #[Date('H:i')]
    public $arrival_time;

    #[Required]
    #[TypeEnum(VehicleType::class)]
    public $return_vehicle_type;

    #[Nullable]
    #[Exists(Airline::class, 'code')]
    public $return_airline_code;

    #[Nullable]
    #[TypeString]
    public $return_aircraft_code;

    #[Nullable]
    #[Date('H:i')]
    public $return_departure_time;

    #[Nullable]
    #[Date('H:i')]
    public $return_arrival_time;

    #[Required()]
    #[Min(1)]
    public $seats;

    #[Nullable]
    #[TypeInteger()]
    public $booking_expiration_date = 0;

    #[Nullable]
    #[TypeInteger()]
    public $release_period = 0;

    #[Nullable]
    #[Url()]
    public $tour_itinerary_file;

    #[Nullable]
    #[Url()]
    public $tour_itinerary_file_without_logo;

    #[Required]
    #[TypeList(SalePriceDTO::class)]
    public $sale_prices;
}

class RangeDate extends ValidatedDTO
{
    #[Required]
    #[Date('Y-m-d')]
    public $from;

    #[Required]
    #[Date('Y-m-d')]
    #[Custom('checkEndDate', 'End date must be after start date')]
    public $to;

    public static function checkEndDate(mixed &$value, array &$otherValues): bool
    {
        $from = CoreDate::parse($otherValues['from']);
        $to = CoreDate::parse($value);
        return $to > $from;
    }
}