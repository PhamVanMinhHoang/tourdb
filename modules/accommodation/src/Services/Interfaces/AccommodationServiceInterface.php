<?php

namespace Vietiso\Modules\Accommodation\Services\Interfaces;

use Vietiso\Core\Pagination\Paginator;

interface AccommodationServiceInterface
{
    public function findById(int $id);
    public function list(array $filters = []): Paginator;
    public function create(array $data);
    public function update(int $id, array $data);
}