<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Custom;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class ConfigAgeDTO extends ValidatedDTO
{
    #[Nullable]
    #[TypeInteger()]
    public $from_age;

    #[Nullable]
    #[TypeInteger()]
    #[Custom('checkToAge', 'The to age must be greater than from age.')]
    public $to_age;

    public static function checkToAge(mixed &$value, array &$otherValues): bool
    {
        if (is_null($otherValues['from_age'])) {
            return true;
        }

        return $value > $otherValues['from_age'];
    }
}
