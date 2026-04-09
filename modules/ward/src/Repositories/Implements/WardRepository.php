<?php

namespace Vietiso\Modules\Ward\Repositories\Implements;

use Vietiso\Modules\Ward\Models\Ward;
use Vietiso\Modules\Ward\Repositories\Interfaces\WardRepositoryInterface;

class WardRepository implements WardRepositoryInterface
{
    /**
     * Lấy Ward theo code
     */
    public function getWardByCode($code)
    {
        $ward = Ward::where('code', $code)->first();

        if ($ward) {
            return [
                'id' => $ward['id'],
                'name' => $ward['name'],
                'code' => $ward['code'],
            ];
        }
    }
}