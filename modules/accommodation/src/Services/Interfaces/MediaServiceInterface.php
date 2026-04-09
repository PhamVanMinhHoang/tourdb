<?php
namespace Vietiso\Modules\Accommodation\Services\Interfaces;
use Exception;

interface MediaServiceInterface
{
    /**
     * Lấy url của media theo Id.
     * @param int $id
     * @return string|null
     */
    public function getUrlById(int $id): ?string;

    /**
     * Upload a file to the media service.
     *
     * @param mixed $file The file to upload.
     * @param int $businessId The ID of the business to which the file belongs.
     * @return int The ID of the uploaded media file.
     */
    public function upload(mixed $file, int $businessId): int;

    /**
     * Xóa bản ghi media theo Id.
     * Gọi từ repository.
     * Sau đó xóa file vật lý.
     * @param int $id
     * @return bool
     * @throws Exception
     */
    public function deleteById(int $id): bool;

}