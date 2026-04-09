<?php

namespace Vietiso\Modules\Accommodation\Services\Implements;

use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\AccommodationSocialRepositoryInterface;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\SocialMediaTypeRepositoryInterface;
use Vietiso\Modules\Accommodation\Services\Interfaces\AccommodationSocialServiceInterface;
use function Symfony\Component\Clock\now;

class AccommodationSocialService implements AccommodationSocialServiceInterface
{
    protected AccommodationSocialRepositoryInterface $accommodationSocialRepository;
    protected SocialMediaTypeRepositoryInterface $socialMediaTypeRepository;

    public function __construct(
        AccommodationSocialRepositoryInterface $accommodationSocialRepository,
        SocialMediaTypeRepositoryInterface $socialMediaTypeRepository
    )
    {
        $this->accommodationSocialRepository = $accommodationSocialRepository;
        $this->socialMediaTypeRepository = $socialMediaTypeRepository;
    }

    public function listFullSocial(int $accId): array
    {
        $socialTypes = $this->socialMediaTypeRepository->list();
        $socials = $this->accommodationSocialRepository->listByAccommodation($accId);

        $rows = $socials->map(function ($s) use ($socialTypes) {
            $t = $socialTypes->get($s['social_type_id']);
            return [
                'type' => [
                    'id'    => (int)$t['id'],
                    'code'  => $t['code'],
                    'label' => $t['label'],
                ],
                'social' => $s ? [
                    'id'      => (int)$s['id'],
                    'url'     => $s['url'],
                    'sort_order' => (int)$s['sort_order'],
                ] : null,
            ];
        });
        return $rows->toArray();
    }

    public function create($data, int $accommodationId)
    {
        $rows = [];
        foreach ($data as $key => $s) {
            $rows[] = [
                'accommodation_id' => $accommodationId,
                'social_type_id'   => $s->social_type_id,
                'url'              => $s->url,
                'sort_order'       => $key,
                'created_at'       => date('Y-m-d H:i:s'),
            ];
        }

        return $this->accommodationSocialRepository->create($rows);
    }

    /**
     * Xóa các social của 1 accommodation
     * Gọi từ AccommodationSocialRepository
     * @param int $accommodationId
     */
    public function deleteByAccommodationId(int $accommodationId)
    {
        return $this->accommodationSocialRepository->deleteByAccommodation($accommodationId);
    }
}