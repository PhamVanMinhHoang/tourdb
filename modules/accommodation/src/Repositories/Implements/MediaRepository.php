<?php

namespace Vietiso\Modules\Accommodation\Repositories\Implements;

use Exception;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Modules\Accommodation\Models\Media;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\MediaRepositoryInterface;
use Vietiso\Modules\Common\Services\BaseService;

class MediaRepository extends BaseService implements MediaRepositoryInterface
{
    protected string $model = Media::class;
    /**
     * Tạo bản ghi media mới.
     * Trả về Id của bản ghi mới được tạo.
     * @param array $data
     * @return int
     */
    public function create(array $data): int
    {
        return DB::transaction(function () use ($data) {
            return $this->model()->insertGetId($data);
        });
    }

    /**
     * Lấy url của media theo Id.
     * @param int $id
     * @return string|null
     */
    public function getUrlById(int $id): ?string
    {
        $media = $this->model()->find($id);
        if ($media) {
            return $media->url;
        }
        return null;
    }

    /**
     * Xóa bản ghi media theo Id.
     * @param int $id
     * @return bool
     * @throws Exception
     */
    public function deleteById(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $media = $this->model()->find($id);
            if ($media) {
                return $media->delete();
            }
            return false;
        });
    }

    /**
     * Lấy path của media theo Id.
     * @param int $id
     * @return string|null
     */
    public function getPathById(int $id): ?string
    {
        $media = $this->model()->find($id);
        if ($media) {
            return $media->path;
        }

        return null;
    }

}