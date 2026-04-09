<?php

namespace Vietiso\Modules\Gallery\Services;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface GalleryServiceInterface extends BaseServiceInterface
{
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
    ): Collection;
}
