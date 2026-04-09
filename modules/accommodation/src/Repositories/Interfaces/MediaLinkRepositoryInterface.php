<?php

namespace Vietiso\Modules\Accommodation\Repositories\Interfaces;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface MediaLinkRepositoryInterface extends BaseServiceInterface
{
    /**
     * Lấy url của cover image theo owner type và owner id.
     * @param string $ownerType
     * @param int $ownerId
     * @return string|null
     */
    public function getCoverImageUrl(string $ownerType, int $ownerId): ?string;

    /**
     * Lấy các gallery image url theo owner type và owner id.
     * @param string $ownerType
     * @param int $ownerId
     * @return Collection
     */
    public function getGalleryImageUrls(string $ownerType, int $ownerId): Collection;


    public function getByOwner(string $ownerType, int $ownerId, ?string $role = null);

    /**
     * @param array $data
     * @return bool
     */
    public function create(array $data): bool;

    /**
     * Lấy media id của cover media.
     * @param string $ownerType
     * @param int $ownerId
     * @return int|null
     */
    public function getCoverMediaId(string $ownerType, int $ownerId): ?int;

    /**
     * Xóa media link theo media id.
     * @param int $mediaId
     * @return bool
     * @throws \Exception
     */
    public function deleteByMediaId(int $mediaId): bool;

}