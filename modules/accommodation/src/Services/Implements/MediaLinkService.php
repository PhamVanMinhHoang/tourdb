<?php

namespace Vietiso\Modules\Accommodation\Services\Implements;

use Exception;
use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\MediaLinkRepositoryInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\MediaLinkServiceInterface;

class MediaLinkService implements MediaLinkServiceInterface
{
    protected MediaLinkRepositoryInterface $mediaLinkRepository;
    public function __construct(MediaLinkRepositoryInterface $mediaLinkRepository)
    {
        $this->mediaLinkRepository = $mediaLinkRepository;
    }

    /**
     * Lấy url của cover image theo owner type và owner id.
     * Gọi từ MediaLinkRepository.
     * @param string $ownerType
     * @param int $ownerId
     * @return string|null
     */
    public function getCoverImageUrl(string $ownerType, int $ownerId): ?string
    {
        return $this->mediaLinkRepository->getCoverImageUrl($ownerType, $ownerId);
    }

    public function getGalleryImageUrls(string $ownerType, int $ownerId): Collection
    {
        return $this->mediaLinkRepository->getGalleryImageUrls($ownerType, $ownerId);
    }


    /**
     * Tìm media link theo owner Type, owner ID, và role nếu có. Sau đó trả về media_id
     * @param string $ownerType
     * @param int $ownerId
     * @param string|null $role
     * @return array
     */
    public function getByOwner(string $ownerType, int $ownerId, string $role = null): array
    {
        return $this->mediaLinkRepository->getByOwner($ownerType, $ownerId, $role);
    }

    public function create(array $data): bool
    {
        return $this->mediaLinkRepository->create($data);
    }

    /**
     * Lấy media id của cover image theo owner type và owner id.
     * Gọi từ MediaLinkRepository.
     * @param string $ownerType
     * @param int $ownerId
     * @return int|null
     */
    public function getCoverImageId(string $ownerType, int $ownerId): ?int
    {
        return $this->mediaLinkRepository->getCoverMediaId($ownerType, $ownerId);
    }

    /**
     * Xóa media link theo media id.
     * Gọi từ MediaLinkRepository.
     * @param int $mediaId
     * @return bool
     * @throws Exception
     */
    public function deleteByMediaId(int $mediaId): bool
    {
        return $this->mediaLinkRepository->deleteByMediaId($mediaId);
    }
}