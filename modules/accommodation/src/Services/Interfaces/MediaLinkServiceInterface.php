<?php

namespace Vietiso\Modules\Accommodation\Services\Interfaces;

use Vietiso\Core\Collection\Collection;

interface MediaLinkServiceInterface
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
     * Gọi từ MediaLinkRepository.
     * @param string $ownerType
     * @param int $ownerId
     * @return Collection
     */
    public function getGalleryImageUrls(string $ownerType, int $ownerId): Collection;

    public function getByOwner(string $ownerType, int $ownerId, ?string $role = null): array;

    public function create(array $data): bool;

    /**
     * Lấy media id của cover image theo owner type và owner id.
     * Gọi từ MediaLinkRepository.
     * @param string $ownerType
     * @param int $ownerId
     * @return int|null
     */
    public function getCoverImageId(string $ownerType, int $ownerId): ?int;

    /**
     * Xóa media link theo media id.
     * Gọi từ MediaLinkRepository.
     * @param int $mediaId
     * @return bool
     */
    public function deleteByMediaId(int $mediaId): bool;
}