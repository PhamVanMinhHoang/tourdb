<?php

namespace Vietiso\Modules\Accommodation\Repositories\Implements;

use Exception;
use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Modules\Accommodation\Enums\MediaRoleEnum;
use Vietiso\Modules\Accommodation\Models\MediaLink;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\MediaLinkRepositoryInterface;
use Vietiso\Modules\Common\Services\BaseService;

class MediaLinkRepository extends BaseService implements MediaLinkRepositoryInterface
{
    protected string $model = MediaLink::class;

    /**
     * Lấy url của cover image theo owner type và owner id.
     * @param string $ownerType
     * @param int $ownerId
     * @return string|null
     */
    public function getCoverImageUrl(string $ownerType, int $ownerId): ?string
    {
        $mediaRole = MediaRoleEnum::COVER->value;

        $row = DB::query()->table('media_links as ml')
            ->join('media', 'media.id', 'ml.media_id')
            ->where('ml.owner_type', $ownerType)
            ->where('ml.owner_id', $ownerId)
            ->where('ml.role', $mediaRole)
            ->orderBy('ml.sort_order', 'desc')->orderBy('ml.id', 'desc')
            ->first();

        return $row ? $row['url'] : null;
    }

    /**
     * Lấy các gallery image url theo owner type và owner id.
     * @param string $ownerType
     * @param int $ownerId
     * @return Collection
     */
    public function getGalleryImageUrls(string $ownerType, int $ownerId): Collection
    {
        $mediaRole = MediaRoleEnum::GALLERY->value;
        $rows = DB::query()->table('media_links as ml')
            ->join('media', 'media.id', 'ml.media_id')
            ->where('ml.owner_type', $ownerType)
            ->where('ml.owner_id', $ownerId)
            ->where('ml.role', $mediaRole)
            ->orderBy('ml.sort_order')->orderBy('ml.id')
            ->select('media.id','media.url','media.width','media.height','ml.sort_order','ml.alt');
        return $rows->get();
    }

    /**
     * Tìm các media link theo owner Type, owner ID, và role nếu có.
     * Sau đó trả về mảng chứa các media_id và owner_id.
     * @param string $ownerType
     * @param int $ownerId
     * @param string|null $role
     * @return Collection
     */
    public function getByOwner(string $ownerType, int $ownerId, ?string $role = null)
    {
        return DB::query()->table('default_media_links as ml')
            ->join('default_media as m', 'm.id', '=', 'ml.media_id')
            ->where('ml.owner_type', $ownerType)
            ->where('ml.owner_id', $ownerId)
            ->where('ml.role', $role)
            ->orderBy('ml.sort_order')->orderBy('ml.id')
            ->get(['m.id','m.url','m.width','m.height','ml.sort_order','ml.alt']);
    }

    /**
     * Tạo bản ghi media link mới.
     * @param array $data
     * @return bool
     */
    public function create(array $data): bool
    {
        return $this->model()->insert($data);
    }

    /**
     * Lấy media id của cover media.
     * @param string $ownerType
     * @param int $ownerId
     * @return int|null
     */
    public function getCoverMediaId(string $ownerType, int $ownerId): ?int
    {
        $mediaRole = MediaRoleEnum::COVER->value;
        $row = DB::query()->table('media_links')
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->where('role', $mediaRole)
            ->orderBy('sort_order')->orderBy('id')
            ->first(['media_id']);

        return $row ? (int)$row['media_id'] : null;
    }

    /**
     * Xóa media link theo media id.
     * @param int $mediaId
     * @return bool
     * @throws Exception
     */
    public function deleteByMediaId(int $mediaId): bool
    {
        return DB::transaction(function () use ($mediaId) {
            $mediaLink = $this->model()->where('media_id', $mediaId)->first();
            if ($mediaLink) {
                return $mediaLink->delete();
            }
            return false;
        });
    }
}