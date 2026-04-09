<?php

namespace Vietiso\Modules\Province\Repositories\Implements;

use Throwable;
use Vietiso\Modules\Province\Models\Province;
use Vietiso\Modules\Province\Repositories\Interfaces\ProvinceRepositoryInterface;

class ProvinceRepository implements ProvinceRepositoryInterface
{
    /**
     * Lấy tỉnh thành phố theo ID
     * @param int $id
     * @return array|null
     * @throws Throwable
     * @return array|null
     */
    public function getProvinceById(int $id): ?array
    {
        $province = Province::find($id);

        if ($province) {
            return [
                'id' => $province->id,
                'name' => $province->name,
                'code' => $province->code,
            ];
        }

        return null; // Trả về null nếu không tìm thấy tỉnh thành phố
    }

    /**
     * Lấy tỉnh thành phố theo mã
     * @param string $code
     * @return array|null
     * @throws Throwable
     */
    public function getProvinceByCode(string $code): ?array
    {
        $province = Province::where('code', $code)->first();

        if ($province) {
            return [
                'id' => $province['id'],
                'name' => $province['name'],
                'code' => $province['code'],
            ];
        }

        return null; // Trả về null nếu không tìm thấy tỉnh thành phố
    }
}