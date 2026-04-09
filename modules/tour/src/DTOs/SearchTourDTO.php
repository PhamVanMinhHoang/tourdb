<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\BaseDTO\BaseDTO;

class SearchTourDTO extends BaseDTO
{
    public string $keyword;

    public ?bool $is_online = null;

    public float $number_day = 0;

    public int $per_page = 10;
}