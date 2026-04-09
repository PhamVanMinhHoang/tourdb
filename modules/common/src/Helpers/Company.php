<?php

namespace Vietiso\Modules\Common\Helpers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\HttpClient\Facade\Http;

class Company
{
    /**
     * Lấy danh sách nhân viên trong công ty
     */
    public static function listStaff($business_id, $lang_id = 'en', $full_info = 0): array
    {
        $business_id = Context::get('user.business_id');

        #-- Danh sách user trong company
        $res = Http::connect($lang_id)->post('profile/list_potential_contact', [
            'potential_id' => $business_id,
        ]);

        // Kiểm tra response và lấy data
        if (!$res->successful()) {
            return [];
        }
        $resData = $res->json();

        // Lấy full thông tin nhân viên
        if ($full_info) {
            return $resData['lstPC'];
        }

        return array_map(function ($value) {
            return $value['name'];
        }, $resData['lstPC']);
    }

    public static function getListPotentialContactIdByIds(iterable $potentialContactIds): array
    {
        $res = Http::connect('en')->post('list_potential_contacts_by_ids', [
            'ids' => iterator_to_list($potentialContactIds),
        ]);

        if ($res->successful() && $res->json('result') == 'success') {
            return $res->json('data');
        }

        return [];
    }
}