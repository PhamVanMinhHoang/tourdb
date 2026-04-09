<?php

namespace Vietiso\Modules\Accommodation\Services\Implements;

use Throwable;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Http\Exception\NotFoundHttpException;
use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Accommodation\Enums\MediaOwnerTypeEnum;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\AccommodationRepositoryInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\AccommodationServiceInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\AccommodationSocialServiceInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\MediaLinkServiceInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\MediaServiceInterface;
use Vietiso\Modules\Province\Repositories\Interfaces\ProvinceRepositoryInterface;
use Vietiso\Modules\Ward\Repositories\Interfaces\WardRepositoryInterface;
use function Symfony\Component\Clock\now;

class AccommodationService implements AccommodationServiceInterface
{
    protected MediaServiceInterface $mediaService;
    protected AccommodationRepositoryInterface $accommodationRepository;
    protected ProvinceRepositoryInterface $provinceRepository;
    protected WardRepositoryInterface $wardRepository;
    protected MediaLinkServiceInterface $mediaLinkService;
    protected AccommodationSocialServiceInterface $accommodationSocialService;

    public function __construct(
        MediaServiceInterface $mediaService,
        AccommodationRepositoryInterface $accommodationRepository,
        ProvinceRepositoryInterface $provinceRepository,
        MediaLinkServiceInterface $mediaLinkService,
        AccommodationSocialServiceInterface $accommodationSocialService,
        WardRepositoryInterface $wardRepository,
    )
    {
        $this->accommodationRepository = $accommodationRepository;
        $this->mediaService = $mediaService;
        $this->provinceRepository = $provinceRepository;
        $this->mediaLinkService = $mediaLinkService;
        $this->accommodationSocialService = $accommodationSocialService;
        $this->wardRepository = $wardRepository;
    }

    /**
     * Lấy các thông tin của cơ sở lưu trú theo ID.
     * Cùng với các thông tin về media liên quan, các socials.
     * @param int $id
     * @return array
     */
    public function findById(int $id): array
    {
        $businessId = Context::get('user.business_id');
        $row = $this->accommodationRepository->detail($id, $businessId);
        if (!$row) throw new NotFoundHttpException('Accommodation not found');

        // Decode weekend mask
        $row['weekend_days'] = $this->decodeWeekendMask((int)$row['weekend_mask']);

        $mediaOwnerType = MediaOwnerTypeEnum::ACCOMMODATION->value;
        // Get cover image url
        $coverImageUrl = $this->mediaLinkService->getCoverImageUrl($mediaOwnerType, $row['id']);
        // Get gallery image
        $galleryImages = $this->mediaLinkService->getGalleryImageUrls($mediaOwnerType, $row['id']);

        // Get Full Socials
        $fullSocials = $this->accommodationSocialService->listFullSocial($id);

        return [
            'accommodation' => $row,
            'cover_image' => $coverImageUrl,
            'gallery_images' => $galleryImages,
            'socials' => $fullSocials,
        ];
    }

    /**
     * Lấy danh sách cơ sở lưu trú.
     * Có thể chọn per page, sắp xếp theo ngày tạo, tìm kiếm theo tên.
     * @param array $filters
     * @return Paginator
     */
    public function list(array $filters = []): Paginator
    {
        $businessId = Context::get('user.business_id');

        return $this->accommodationRepository->list($filters, $businessId);
    }


    /**
     * @throws \Exception
     */
    public function create(array $data)
    {
        $businessId = Context::get('user.business_id');
        return DB::transaction(function () use ($data, $businessId) {
            // Upload logo and get media ID
            $logo = $data['logo'] ?? null;
            $media_id = $this->mediaService->upload($logo, $businessId, 'logo');
            $data['logo_media_id'] = $media_id;

            // Upload cover image and get media ID
            $cover = $data['cover_photo'] ?? null;
            $media_id = $this->mediaService->upload($cover, $businessId, 'cover');
            $data['cover_media_id'] = $media_id;

            // ** Accommodation
            // Prepare data for creating accommodation
            $ac_data = $this->prepareData($data, $businessId);
            // Create
            $accommodation = $this->accommodationRepository->create($ac_data);

            // ** Media Links
            // Prepare media link data
            $media_link_data = $this->prepareMetaLinks($data['cover_media_id'], $accommodation['id'], 'cover');
            // Create
            $is_media_link = $this->mediaLinkService->create($media_link_data);
            // ** Socials
            if (!empty($data['socials']) && is_array($data['socials'])) {
                $is_acc_social = $this->accommodationSocialService->create($data['socials'], $accommodation['id']);
            }

            return [
                'id' => $accommodation->id,
                'name' => $accommodation->name,
                'created_at' => $accommodation->created_at,
            ];
        });
    }

    public function update(int $id, array $data)
    {
        // Lấy media_id cũ để xóa nếu có thay đổi
        $oldLogoMediaId = $this->accommodationRepository->getLogoMediaId($id);
        $mediaAccType = MediaOwnerTypeEnum::ACCOMMODATION->value;
        $oleCoverMediaId = $this->mediaLinkService->getCoverImageId($mediaAccType, $id);

        $newLogoMediaId  = null;
        $newCoverMediaId = null;

        // Transaction update Accommodation + thêm media/media link + socials mới + xóa media/media link + socials cũ
        return DB::transaction(function () use ($id, $data, $oldLogoMediaId, $oleCoverMediaId, &$newLogoMediaId, &$newCoverMediaId) {
            $businessId = Context::get('user.business_id');
            // Upload logo and get media ID
            if (!empty($data['logo'])) {
                $newLogoMediaId = $this->mediaService->upload($data['logo'], $businessId, 'logo');
                $data['logo_media_id'] = $newLogoMediaId;
            }
            // Upload cover image and get media ID
            if (!empty($data['cover_photo'])) {
                $newCoverMediaId = $this->mediaService->upload($data['cover_photo'], $businessId, 'cover');
                $data['cover_media_id'] = $newCoverMediaId;
            }

            // ** Accommodation
            // Prepare data for creating accommodation
            $ac_data = $this->prepareData($data, $businessId);
            // Update
            $is_accommodation = $this->accommodationRepository->updateAccommodation($id, $ac_data);

            // ** Media Links
            if ($newCoverMediaId) {
                // Prepare media link data
                $media_link_data = $this->prepareMetaLinks($newCoverMediaId, $id, 'cover');
                // Create
                $is_media_link = $this->mediaLinkService->create($media_link_data);

                // Xóa media link cũ
                if ($oleCoverMediaId) {
                    $is_del_media_link = $this->mediaLinkService->deleteByMediaId($oleCoverMediaId);
                }
            }

            // ** Socials
            if (isset($data['socials']) && is_array($data['socials'])) {
                // Xóa socials cũ
                $is_del_socials = $this->accommodationSocialService->deleteByAccommodationId($id);
                // Tạo socials mới
                if (!empty($data['socials'])) {
                    $is_acc_social = $this->accommodationSocialService->create($data['socials'], $id);
                }
            }

            // Xóa media cũ nếu có thay đổi
            if ($newLogoMediaId && $oldLogoMediaId) {
                $is_del_logo = $this->mediaService->deleteById($oldLogoMediaId);
            }
            if ($newCoverMediaId && $oleCoverMediaId) {
                $is_del_cover = $this->mediaService->deleteById($oleCoverMediaId);
            }

            return true;
        });

    }

    /**
     * Prepare the data for creating accommodation.
     * @param array $data
     * @param $businessId
     * @return array
     * @throws Throwable
     */
    public function prepareData(array $data, $businessId): array
    {
        $userId = Context::get('user.user_id');
        $provinceId = $this->provinceRepository->getProvinceByCode($data['province_code'])['id'];
        $wardId = $this->wardRepository->getWardByCode($data['ward_code'])['id'];

        // Xử lý weekend_days thành weekend_mask
        $weekendMask = $this->makeWeekendMask($data['weekend_days'] ?? null);

        return [
            'business_id' => $businessId,
            'type_id' => $data['type_id'],
            'code' => $data['code'] ?? '',
            'name' => $data['name'],
            'star_class' => $data['star_class'] ?? 5,
            'description' => $data['description'] ?? '',
            'checkin_from' => $data['checkin_from'] ?? '14:00',
            'checkin_to' => $data['checkin_to'] ?? '23:00',
            'checkout_from' => $data['checkout_from'] ?? '05:00',
            'checkout_to' => $data['checkout_to'] ?? '12:00',
            'weekend_mask' => $weekendMask,
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? '',
            'website_type_id' => $data['website_type_id'] ?? 1,
            'website_host' => $data['website_host'] ?? '',
            'logo_media_id' => $data['logo_media_id'],
            'ward_id' => $wardId,
            'province_id' => $provinceId,
            'address_line' => $data['address_line'] ?? '',
            'latitude' => $data['latitude'] ?? 0,
            'longitude' => $data['longitude'] ?? 0,
            'status' => $data['status'] ?? 1,
            'is_featured' => $data['is_featured'] ?? 0,
            'created_by' => $userId,
        ];
    }

    /**
     * Prepare the data for create meta links.
     * @param int $mediaId
     * @param int $ac_id
     * @param string $role
     * @return array
     */
    public function prepareMetaLinks(int $mediaId, int $ac_id, string $role): array
    {
        return [
            'media_id' => $mediaId,
            'owner_type' => 'ACCOMMODATION',
            'owner_id' => $ac_id,
            'role' => $role,
        ];
    }

    /**
     * weekend_days: mảng các ngày [1..7] (Mon..Sun) => bitmask (Mon=1, Tue=2, ... Sun=64)
     */
    private function makeWeekendMask(?array $days): int
    {
        if (empty($days)) return 96; // mặc định T7 + CN (64+32)
        $mask = 0;
        foreach ($days as $d) {
            $bit = match((int)$d){
                1 => 1, 2 => 2, 3 => 4, 4 => 8, 5 => 16, 6 => 32, 7 => 64,
                default => 0
            };
            $mask |= $bit;
        }
        return $mask;
    }

    private function decodeWeekendMask(int $mask): array
    {
        // Mon..Sun = 1..7, bitmask 1,2,4,8,16,32,64
        $map = [1=>1,2=>2,3=>4,4=>8,5=>16,6=>32,7=>64];
        $out = [];
        foreach ($map as $day => $bit) {
            if ($mask & $bit) $out[] = $day;
        }
        return $out ?: [6,7]; // mặc định nếu = 0
    }

}