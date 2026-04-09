<?php

namespace Vietiso\Modules\Gallery\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Gallery\Models\Gallery;
use Vietiso\Modules\Common\Services\BaseService;

class GalleryService extends BaseService implements GalleryServiceInterface
{
    protected string $model = Gallery::class;

    /**
     * Danh sách thư viện ảnh.
     */
    public function getGallery(
        string $module,
        int $module_id,
        string $lang_id = 'vi',
        string $orderField = 'order_no',
        string $orderBy = 'desc',
        int $limit = 0,
    ): Collection {
        $query = $this->model::whereNull('deleted_at')
            ->where("lang_id", $lang_id)
            ->where("module", $module)
            ->where("module_id", $module_id)
            ->orderBy($orderField, $orderBy);

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }
}
