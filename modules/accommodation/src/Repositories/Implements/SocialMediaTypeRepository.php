<?php

namespace Vietiso\Modules\Accommodation\Repositories\Implements;

use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Database\DB;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\SocialMediaTypeRepositoryInterface;

class SocialMediaTypeRepository implements SocialMediaTypeRepositoryInterface
{
    public function list(): Collection
    {
        return DB::query()->table('social_media_types')
            ->get();
    }
}