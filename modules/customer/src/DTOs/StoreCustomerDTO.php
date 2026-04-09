<?php

namespace Vietiso\Modules\Customer\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Date;
use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\Unique;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Country\Models\Country;
use Vietiso\Modules\Customer\Enums\CustomerGender;
use Vietiso\Modules\Customer\Enums\CustomerType;
use Vietiso\Modules\Customer\Enums\PriorityLevel;
use Vietiso\Modules\Customer\Models\Customer;
use Vietiso\Modules\Province\Models\Province;

class StoreCustomerDTO extends ValidatedDTO
{
    #[Nullable]
    #[TypeEnum(CustomerType::class)]
    public $type;

    #[Required]
    #[TypeString]
    #[Unique(
        tableOrModel: Customer::class,
        field: 'full_name',
        where: 'whereUniqueCustomer',
        message: 'FullName already exists!'
    )]
    public $full_name;

    #[Nullable]
    #[TypeEnum(CustomerGender::class)]
    public $gender;

    #[Required]
    #[Date]
    public $dob;

    #[Required]
    #[TypeInteger]
    #[Unique(
        tableOrModel: Customer::class,
        field: 'id_number'
    )]
    public $id_number;

    #[Required]
    #[Date]
    public $id_issue_date;

    #[Required]
    #[TypeInteger]
    public $phone;

    #[Required]
    #[Email]
    #[Unique(
        tableOrModel: Customer::class,
        field: 'email',
        message: 'An account already exists with this email!'
    )]
    public $email;

    #[Nullable]
    #[Exists(Country::class, 'code')]
    public $country_code;

    #[Nullable]
    #[Exists(Province::class, 'code')]
    public $province_code;

    #[Nullable]
    public $address;

    #[Nullable]
    public $status;

    #[Nullable]
    public $created_by;

    #[Nullable]
    public $updated_by;

    #[Nullable]
    #[TypeEnum(PriorityLevel::class)]
    public $priority_level;

    #[Nullable]
    public $note;

    public static function whereUniqueCustomer($query, $value, $values)
    {
        if (isset($values['customer'])) {
            $query->where('id', $values['customer'], '!=');
        }
    }
}