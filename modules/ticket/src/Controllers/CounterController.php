<?php

namespace Vietiso\Modules\Ticket\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Filesystem\Facade\Filesystem;
use Vietiso\Core\Http\File\UploadedFile;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Common\Helpers\Company;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Ticket\DTOs\CounterDTO;
use Vietiso\Modules\Ticket\Middlewares\IdentifyCounter;
use Vietiso\Modules\Ticket\Models\Counter;
use Vietiso\Modules\Ticket\Models\CounterPotentialContact;
use Vietiso\Modules\Ticket\Services\CounterServiceInterface;

#[Group(
    prefix: 'api/counters',
    middlewares: [AuthMiddleware::class]
)]
class CounterController
{
    public function __construct(
        protected CounterServiceInterface $counterService
    ) {}

    #[Post(
        uri: '/create',
        description: 'Thêm quầy bán quầy',
    )]
    public function create(Request $request)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $user = Context::get('user');
        $business_id = $user['business_id'];

        #-- Lấy danh sách user trong company
        $staff_data = Company::listStaff($business_id, $lang_id, 1);
        $list_potential = [];
        foreach ($staff_data as $key => $value) {
            $list_potential[] = [
                'title' => $value['name'],
                'value' => $key,
            ];
        }

        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => [
                'list_potential' => $list_potential,
            ]
        ], 200);
    }

    #[Post(
        uri: '/store',
        description: 'Thêm mới quầy',
    )]
    public function store(Request $request, CounterDTO $counterDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $arr_potential_contact_id = $request->input('arr_potential_contact_id', []);
        unset($counterDTO->arr_potential_contact_id);

        $success = DB::transaction(function () use ($counterDTO, $lang_id, $arr_potential_contact_id) {
            $counterDTO->lang_id = $lang_id;

            // Trung tên quầy trong điểm bán
            $check = $this->counterService->checkExistCounterTitleInPlace($counterDTO->place_id, $counterDTO->title);
            if ($check) {
                return Response::json([
                    'message' => 'Trung tên quầy trong điểm bán',
                ], 400);
            }

            // Xử lý upload ảnh "image"
            if (!empty($counterDTO->image) && $counterDTO->image instanceof UploadedFile) {
                $imagePath = $counterDTO->image->move('counters');
                $counterDTO->image = $imagePath;
            }

            $counter = Counter::create([
                ...$counterDTO,
            ]);

            if ($counter->id) {
                // Thêm người bán quầy trong quầy
                $arr_counter_potential_contact = [];
                if (!empty($arr_potential_contact_id)) {
                    foreach ($arr_potential_contact_id as $item) {
                        $arr_counter_potential_contact[] = CounterPotentialContact::create([
                            "counter_id"            => $counter->id,
                            "potential_contact_id"  => $item,
                        ]);
                    }
                }
            }

            return [
                'counter'                       => $counter,
                'arr_counter_potential_contact' => $arr_counter_potential_contact
            ];
        });

        if ($success) {
            return Response::json([
                'message' => 'Tạo thành công',
                'data' => $success,
            ], 201);
        }

        return Response::json([
            'message' => 'Có lỗi đã xảy ra',
        ], 500);
    }

    #[Post(
        uri: '/list',
        description: '
            Danh sách quầy.
            Lưu ý api này có thể truyền per_page = 0 để lấy toàn bộ.
            Mục đích để đồng bộ dữ liệu vào database của điểm đến.
        ',
    )]
    public function list(Request $request)
    {
        $business_id    = (int) Context::get('user.business_id');
        $lang_id        = $request->getPreferredLanguage() ?? 'vi';
        $keyword        = $request->input('keyword', '');
        $orderField     = $request->input('order_field', 'order_no');
        $orderBy        = $request->input('order_by', 'desc');
        $place_id       = (int) $request->input('place_id', 0);
        $page           = (int) $request->input('page', 1);
        $per_page       = (int) $request->input('per_page', 10);

        $counter = Counter::whereNull('deleted_at')
            ->where("place_id", $place_id)
            ->where("business_id", $business_id);

        if ($lang_id !== '*') {
            $counter->where('lang_id', $lang_id);
        }

        if (!empty($keyword)) {
            $counter->where('title', "%$keyword%", 'like');
        }

        if ($per_page) {
            $counter = $counter->orderBy($orderField, $orderBy)
                ->paginate($per_page, $page);
        } else {
            $counter = $counter->orderBy($orderField, $orderBy)
                ->get();
        }

        return Response::json([
            'message'   => 'Lấy dữ liệu thành công',
            'data'      => $counter
        ], 200);
    }

    #[Post(
        uri: '/info/{counter:\d+}',
        description: 'Thông tin quầy',
    )]
    public function info(Request $request, Counter $counter)
    {
        if (!$counter) {
            return Response::json([
                'message' => 'Không tìm thấy quầy',
            ], 404);
        }

        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $user = Context::get('user');
        $business_id = $user['business_id'];

        #-- Lấy danh sách user trong company
        $staff_data = Company::listStaff($business_id, $lang_id, 1);
        $arr_potential_contact_id = CounterPotentialContact::where('counter_id', $counter->id)
            ->pluck('potential_contact_id')
            ->toArray();
        $list_potential = [];
        foreach ($staff_data as $key => $value) {
            $list_potential[] = [
                'title'     => $value['name'],
                'value'     => $key,
                'checked'   => in_array($key, $arr_potential_contact_id) ? true : false,
            ];
        }

        ###
        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => [
                'counter'           => $counter,
                'list_potential'    => $list_potential,
            ]
        ], 200);
    }

    #[Post(
        uri: '/update/{counter:\d+}',
        description: 'Cập nhật quầy',
    )]
    public function update(Request $request, Counter $counter, CounterDTO $counterDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $counterDTO->lang_id = $lang_id;
        $arr_potential_contact_id = $request->input('arr_potential_contact_id', []);
        unset($counterDTO->arr_potential_contact_id);

        $success = DB::transaction(function () use ($counterDTO, $counter, $arr_potential_contact_id) {
            // Xử lý ảnh "image"
            if (!empty($counterDTO->image) && $counterDTO->image instanceof UploadedFile) {
                if ($counterDTO->image->isValid()) {
                    // Xóa ảnh cũ nếu tồn tại
                    if (!empty($counter->getOriginal('image'))) {
                        Filesystem::delete($counter->getOriginal('image'));
                    }
                    // Upload ảnh mới
                    $counterDTO->image = $counterDTO->image->move('counters');
                }
            } else {
                // Không upload ảnh mới => giữ nguyên ảnh cũ
                unset($counterDTO->image);
            }

            $updated = $counter->update($counterDTO);

            if ($updated) {
                // Xóa các nhân viên bán cũ
                CounterPotentialContact::where('counter_id', $counter->id)->delete();
                // Thêm các nhân viên bán mới
                $arr_counter_potential_contact = [];
                if (!empty($arr_potential_contact_id)) {
                    foreach ($arr_potential_contact_id as $item) {
                        $arr_counter_potential_contact[] = CounterPotentialContact::create([
                            "counter_id"            => $counter->id,
                            "potential_contact_id"  => $item,
                        ]);
                    }
                }
            }

            return [
                'counter'                       => $counter,
                'arr_counter_potential_contact' => $arr_counter_potential_contact
            ];
        });

        if ($success) {
            return Response::json([
                'message'   => 'Cập nhật thành công',
                'data'      => $success,
            ], 200);
        }

        return Response::json([
            'message' => 'Cập nhật thất bại',
        ], 500);
    }

    #[Post(
        uri: '/sort',
        description: 'Sắp xếp quầy',
    )]
    public function sort(Request $request)
    {
        $ids = $request->ids;

        if (!empty($ids) && is_array($ids)) {
            if (Counter::sortByIds($ids)) {
                return Response::json([
                    'message' => 'Cập nhật vị trí thành công'
                ]);
            }
        }

        return Response::json([
            'message' => 'Cập nhật vị trí thất bại'
        ], 500);
    }

    #[Post(
        uri: '/delete',
        description: 'Xóa quầy',
    )]
    public function delete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (!is_array($ids) || empty($ids)) {
            return Response::json([
                'message' => 'Danh sách ID không hợp lệ',
            ], 400);
        }
        $count = Counter::whereIn('id', $ids)->update([
            'deleted_at' => date('Y-m-d H:i:s')
        ]);
        if ($count > 0) {
            return Response::json([
                'message' => 'Xóa thành công ' . $count . ' mục',
            ], 200);
        }
        return Response::json([
            'message' => 'Không có mục nào được xóa',
        ], 404);
    }

    #[Post(
        uri: '/update/status/{counter:\d+}',
        description: 'Cập nhật trạng thái quầy',
    )]
    public function updateStatus(Request $request, Counter $counter)
    {
        $is_active = $request->input('is_active', 0);
        $counter_id = $counter->id ?? 0;
        if (!empty($counter_id)) {
            $arr_update = [
                'is_active' => $is_active,
            ];
            $updated = $counter->update($arr_update);
            if ($updated) {
                return Response::json([
                    'message'   => 'Cập nhật thành công',
                    'data'      => $counter,
                ], 200);
            }
        }

        return Response::json([
            'message' => 'Cập nhật thất bại',
        ], 500);
    }

    #[Get(
        uri: 'potential-contact',
        description: 'Lấy danh sách nhân viên bán.',
    )]
    public function getCounterPotentialContact(Request $request, Counter $counter)
    {
        $is_active = $request->input('counter_ids', 0);
        $counter_id = $counter->id ?? 0;
        if (!empty($counter_id)) {
            $arr_update = [
                'is_active' => $is_active,
            ];
            $updated = $counter->update($arr_update);
            if ($updated) {
                return Response::json([
                    'message'   => 'Cập nhật thành công',
                    'data'      => $counter,
                ], 200);
            }
        }

        return Response::json([
            'message' => 'Cập nhật thất bại',
        ], 500);
    }

    #[Get(
        uri: 'in-place',
        middlewares: [IdentifyCounter::class],
        description: 'Lấy sách các quầy offline của điểm đến đang login trên máy pos.',
    )]
    public function getCountersInPlace()
    {
        $counter = Context::get('counter');
        $counters = $this->counterService->getOfflineCountersInPlace($counter->place_id);
        $counters = $counters->map(function ($item) use ($counter) {
            $item->active = false;
            if ($counter->id === $item->id) {
                $item->active = true;
            }

            return $item;
        });

        return Response::json([
            'message' => 'Lấy sách các quầy của điểm đến thành công.',
            'counters' => $counters,
        ]);
    }
}