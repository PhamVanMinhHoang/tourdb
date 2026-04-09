<?php

namespace Vietiso\Modules\Accommodation\Repositories\Interfaces;

use Exception;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface MediaRepositoryInterface extends BaseServiceInterface
{
    /**
     * Tạo bản ghi media mới.
     * Trả về Id của bản ghi vừa tạo.
     * @param array $data
     * @return int
     * @throws Exception
     */
    public function create(array $data): int;

    /**
     * Lấy url của media theo Id.
     * @param int $id
     * @return string|null
     */
    public function getUrlById(int $id): ?string;

    /**
     * Xóa bản ghi media theo Id.
     * @param int $id
     * @return bool
     * @throws Exception
     */
    public function deleteById(int $id): bool;

    /**
     * Lấy path của media theo Id.
     * @param int $id
     * @return string|null
     */
    public function getPathById(int $id): ?string;

}