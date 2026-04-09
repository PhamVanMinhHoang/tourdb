<?php

namespace Vietiso\Modules\Accommodation\Repositories\Implements;

use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Accommodation\Enums\MediaOwnerTypeEnum;
use Vietiso\Modules\Accommodation\Enums\MediaRoleEnum;
use Vietiso\Modules\Accommodation\Models\Accommodation;
use Vietiso\Modules\Accommodation\Repositories\Interfaces\AccommodationRepositoryInterface;
use Vietiso\Modules\Common\Services\BaseService;

class AccommodationRepository extends BaseService implements AccommodationRepositoryInterface
{
    protected string $model = Accommodation::class;

    /**
     * Lấy các thông tin của cơ sở lưu trú theo ID.
     * @param int $id
     * @param int $businessId
     * @return array
     */
    public function detail(int $id, int $businessId): array
    {
        $acc = DB::query()->table('accommodations as a')
            ->leftJoin('accommodation_types as at','at.id','a.type_id')
            ->leftJoin('website_types as wt','wt.id','a.website_type_id')
            ->leftJoin('provinces as p','p.id','a.province_id')
            ->leftJoin('wards as w','w.id','a.ward_id')
            ->leftJoin('review_stats as rs','rs.accommodation_id','a.id')
            ->leftJoin('media', 'media.id', 'a.logo_media_id')
            ->where('a.id', $id)
            ->where('a.business_id', $businessId)
            ->whereNull('a.deleted_at')
            ->select(
                'a.*',
                'at.name as type_name',
                'wt.prefix as website_prefix',
                'p.name as province_name',
                'p.code as province_code',
                'w.name as ward_name',
                'w.code as ward_code',
                'media.url as logo_url',
                DB::raw('COALESCE(default_rs.avg_rating,0) as avg_rating'),
                DB::raw('COALESCE(default_rs.count_total,0) as review_count'),
                'rs.count_5','rs.count_4','rs.count_3','rs.count_2','rs.count_1',
            )
            ->first();

        return $acc;
    }



    public function list(array $filters, $businessId): Paginator
    {
        $perPage = $filters['per_page'];
        $page = $filters['page'];
        $search = $filters['search'];

        $query = $this->model()
            ->leftJoin('accommodation_types', 'accommodation_types.id', 'accommodations.type_id')
            ->leftJoin('review_stats', 'review_stats.accommodation_id', 'accommodations.id')
            ->where('accommodations.business_id', $businessId)
            ->whereNull('accommodations.deleted_at');

        if ($search !== '') {
            $query->where(function ($w) use ($search) {
                $w->where('accommodations.name', "%{$search}%")
                    ->orWhere('accommodations.address_line', "%{$search}%");
            });
        }

        // Subquery: URL ảnh cover (media_links polymorphic)
        // Lấy ảnh có sort_order nhỏ nhất (ưu tiên), nếu không có -> NULL
        $coverUrlSub = DB::raw("
            (
                SELECT m.url
                FROM default_media_links ml
                JOIN default_media m ON m.id = ml.media_id
                WHERE ml.owner_type = 'ACCOMMODATION'
                    AND ml.owner_id   = default_accommodations.id
                    AND ml.role       = 'cover'
                ORDER BY ml.sort_order DESC, ml.id DESC
                LIMIT 1
            ) as cover_url
        ");

        // Chọn các field cần cho UI list
        $query->select(
            'accommodations.id',
            'accommodations.name',
            'accommodations.address_line',
            'accommodations.star_class',
            'accommodations.status',
            'accommodation_types.name as type_name',
            DB::raw('COALESCE(default_review_stats.avg_rating, 0) as avg_rating'),
            DB::raw('COALESCE(default_review_stats.count_total, 0) as review_count'),
            $coverUrlSub
        )
            ->orderByDesc('accommodations.created_at');

        return $query->paginate($perPage, $page);

    }


    /**
     * Create a new accommodation record.
     * @param array $data
     * @return false|Model
     */
    public function create(array $data)
    {
        return $this->model()->create($data);
    }

    /**
     * Cập nhật cơ sở lưu trú.
     * @param int $id
     * @param array $data
     * @return int Số bản ghi bị ảnh hưởng
     */
    public function updateAccommodation(int $id, array $data): int
    {
        return $this->model()
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->update($data);
    }

    /**
     * Lấy logo media id của cơ sở lưu trú.
     * @retrun int|null
     */
    public function getLogoMediaId(int $id): ?int
    {
        $acc = $this->model()
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->select('logo_media_id')
            ->first();

        return $acc ? $acc->logo_media_id : null;
    }
}