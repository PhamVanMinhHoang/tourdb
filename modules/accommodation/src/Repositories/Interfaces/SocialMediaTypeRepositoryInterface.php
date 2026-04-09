<?php

namespace Vietiso\Modules\Accommodation\Repositories\Interfaces;

use Vietiso\Core\Collection\Collection;

interface SocialMediaTypeRepositoryInterface
{
    public function list(): Collection;
}