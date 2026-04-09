<?php

namespace Vietiso\Modules\Common\Services;

use Vietiso\Core\Database\Model\Model;

interface BaseServiceInterface
{
    public function model(): Model;

    public function find(int $id): Model;

    public function delete(string $id): bool;

    public function insert(iterable $fields): bool;

    public function update(string $id, iterable $fields): bool;

    /**
     * Tạo slug theo title và đảm bảo slug nó là unique.
     */
    public function createSlug(int $id, string $title): string;
}