<?php

namespace Vietiso\Modules\Ticket\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Filesystem\Facade\Filesystem;
use Vietiso\Core\Http\File\UploadedFile;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Support\Str;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Common\Enums\PriceType;
use Vietiso\Modules\Common\Enums\TypeWeek;
use Vietiso\Modules\Common\Helpers\Company;
use Vietiso\Modules\Common\Helpers\Money;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Gallery\Services\GalleryServiceInterface;
use Vietiso\Modules\Ticket\Models\Place;
use Vietiso\Modules\Ticket\DTOs\AppDashTicketDTO;
use Vietiso\Modules\Ticket\DTOs\TicketDTO;
use Vietiso\Modules\Ticket\Enums\Highlight;
use Vietiso\Modules\Ticket\Middlewares\IdentifyCounter;
use Vietiso\Modules\Ticket\Models\Ticket;
use Vietiso\Modules\Ticket\Models\TicketHighlight;
use Vietiso\Modules\Ticket\Services\TicketServiceInterface;
use Vietiso\Modules\Ticket\Models\TicketObject;
use Vietiso\Modules\Ticket\Services\TicketObjectServiceInterface;
use Vietiso\Modules\Ticket\Models\TicketPotentialContact;
use Vietiso\Modules\Ticket\Repositories\PlaceRepositoryInterface;
use Vietiso\Modules\Ticket\Services\CounterPotentialContactServiceInterface;
use Vietiso\Modules\Ticket\Services\CounterServiceInterface;
use Vietiso\Modules\Ticket\Services\Contracts\PlaceServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketPotentialContactServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketPriceServiceInterface;

#[Group(
    prefix: 'api/tickets',
    middlewares: [AuthMiddleware::class]
)]
class TicketController
{

    public function __construct(
        protected GalleryServiceInterface $galleryService,
        protected TicketServiceInterface $ticketService,
        protected TicketPriceServiceInterface $ticketPriceService,
        protected TicketObjectServiceInterface $ticketObjectService,
        protected TicketPotentialContactServiceInterface $ticketPotentialContactService,
        protected CounterServiceInterface $counterService,
        protected CounterPotentialContactServiceInterface $counterPotentialContactService,
        protected PlaceServiceInterface $placeService,
        protected PlaceRepositoryInterface $placeRepository,
        protected BookingServiceInterface $bookingService,
    ) {}

    #[Post(
        uri: '/create',
        description: 'Thêm vé',
    )]
    public function create(Request $request)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';

        #-- Điểm nội bật
        $highlights = [];
        foreach (Highlight::cases() as $highlight) {
            $highlights[] = [
                'value' => $highlight->value,
                'title' => $highlight->getTitle($lang_id)
            ];
        }
        if (empty($highlights)) {
            return Response::json([
                'message' => 'Không tìm thấy dữ liệu điểm nổi bật',
                'data' => [
                    'highlight' => []
                ]
            ], 404);
        }

        #-- Mã vé mặc định
        $ticket_code = $this->ticketService->generateTicketCode();

        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => [
                'ticket_code'   => $ticket_code,
                'highlight'     => $highlights,
            ]
        ], 200);
    }

    #[Post(
        uri: '/create/code',
        description: 'Tạo mã vé',
    )]
    public function createCode(Request $request)
    {
        $place_id = $request->input('place_id', '');

        do {
            $ticket_code = $this->ticketService->generateTicketCode();
            $arr = [
                'code'      => $ticket_code,
                'place_id'  => $place_id,
            ];
            $exists = $this->ticketService->checkTicketCodeExists($arr);
        } while ($exists); // nếu trùng thì lặp lại

        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => [
                'ticket_code' => $ticket_code,
            ]
        ], 200);
    }

    #[Post(
        uri: '/store',
        description: 'Thêm mới vé',
    )]
    public function store(Request $request, TicketDTO $ticketDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $success = DB::transaction(function () use ($ticketDTO, $lang_id) {
            $ticketDTO->lang_id = $lang_id;

            // Check mã vé đã tồn tại chưa
            if ($this->ticketService->checkTicketCodeExists($ticketDTO->toArray())) {
                return Response::json([
                    'status' => false,
                    'message' => 'Mã vé đã tồn tại, vui lòng nhập mã khác',
                ], 400);
            }

            // Xử lý upload ảnh "image"
            if (!empty($ticketDTO->image) && $ticketDTO->image instanceof UploadedFile) {
                $imagePath = $ticketDTO->image->move('tickets');
                $ticketDTO->image = $imagePath;
            }

            // Xử lý slug
            $slug = $this->ticketService->createSlug(0, $ticketDTO->title);
            $ticketDTO->slug = $slug;

            $arr_highlight = $ticketDTO->highlight ?? [];
            unset($ticketDTO->highlight);

            $ticket = Ticket::create([
                ...$ticketDTO,
            ]);

            if ($ticket->id) {
                // Thêm điểm nổi bật
                if (!empty($arr_highlight)) {
                    foreach ($arr_highlight as $item) {
                        TicketHighlight::create([
                            "ticket_id"     => $ticket->id,
                            "highlight_id"  => $item,
                        ]);
                    }
                }
            }

            return $ticket;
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
        description: 'Danh sách vé',
    )]
    public function list(Request $request)
    {
        $business_id    = (int) Context::get('user.business_id');
        $lang_id        = $request->getPreferredLanguage() ?? 'vi';
        $place_id       = (int) $request->input('place_id', 0);
        $keyword        = $request->input('keyword', '');
        $page           = $request->input('page', 1);
        $per_page       = $request->input('per_page', 10);
        $orderField     = $request->input('order_field', 'order_no');
        $orderBy        = $request->input('order_by', 'desc');

        $ticket = Ticket::whereNull('deleted_at')
            ->where("business_id", $business_id)
            ->where("place_id", $place_id)
            ->where("lang_id", $lang_id);

        if (!empty($keyword)) {
            $ticket->where('title', "%$keyword%", 'like');
        }

        $ticket = $ticket->orderBy($orderField, $orderBy)
            ->paginate($per_page, $page);

        return Response::json([
            'message' => 'Danh sách vé',
            'data' => $ticket
        ], 200);
    }

    #[Post(
        uri: '/info/{ticket:\d+}',
        description: 'Thông tin vé',
    )]
    public function info(Request $request, Ticket $ticket)
    {
        if (!$ticket) {
            return Response::json([
                'message' => 'Không tìm thấy vé',
            ], 404);
        }

        $lang_id = $request->getPreferredLanguage() ?? 'vi';

        #-- Điểm nổi bật của vé
        $arr_highlight_id = TicketHighlight::where('ticket_id', $ticket->id)
            ->pluck('highlight_id')
            ->toArray();
        $ticket->highlight = $arr_highlight_id;
        // Danh sách điểm nổi bật
        $arr_highlight = [];
        foreach (Highlight::cases() as $highlight) {
            $arr_highlight[] = [
                'value'     => $highlight->value,
                'title'     => $highlight->getTitle($lang_id),
                'checked'   => in_array($highlight->value, $arr_highlight_id),
            ];
        }
        // Gán highlight của ticket = arr_highlight (thay vì chỉ mảng id)
        $ticket->highlight = $arr_highlight;

        ###
        /** --- Đối tượng của vé --- **/
        // // Danh sách đối tượng của điểm 
        // $place_object = $this->placeObjectService->getObjectsByPlaceId($ticket->place_id, $lang_id);

        // Danh sách đối tượng của vé đã chọn
        // $arr_ticket_object = [];
        $ticket_object = $this->ticketObjectService->getObjectsByTicketId($ticket->id);
        // if ($ticket_object->isEmpty()) {
        //     $arr_ticket_object = $ticket_object;
        // }
        $ticket->ticket_object = $ticket_object;
        /** --- End of Đối tượng của vé --- **/

        ###
        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => [
                'ticket' => $ticket,
            ]
        ], 200);
    }

    #[Post(
        uri: '/update/{ticket:\d+}',
        description: 'Cập nhật vé',
    )]
    public function update(Request $request, Ticket $ticket, TicketDTO $ticketDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $ticketDTO->lang_id = $lang_id;
        unset($ticketDTO->code);

        $success = DB::transaction(function () use ($ticketDTO, $ticket) {

            // Xử lý ảnh "image"
            if (!empty($ticketDTO->image) && $ticketDTO->image instanceof UploadedFile) {
                if ($ticketDTO->image->isValid()) {
                    // Xóa ảnh cũ nếu tồn tại
                    if (!empty($image = $ticket->getOriginal('image'))) {
                        Filesystem::delete($image);
                    }
                    // Upload ảnh mới
                    $ticketDTO->image = $ticketDTO->image->move('tickets');
                }
            } else {
                // Không upload ảnh mới => giữ nguyên ảnh cũ
                unset($ticketDTO->image);
            }

            // Xử lý slug
            $slug = $this->ticketService->createSlug($ticket->id, $ticketDTO->title);
            $ticketDTO->slug = $slug;

            $arr_highlight = $ticketDTO->highlight ?? [];
            unset($ticketDTO->highlight);

            $updated = $ticket->update($ticketDTO);

            if ($updated) {
                // Xóa các điểm nổi bật cũ
                TicketHighlight::where('ticket_id', $ticket->id)->delete();

                if (!empty($arr_highlight)) {
                    // Thêm điểm nổi bật mới
                    foreach ($arr_highlight as $item) {
                        TicketHighlight::create([
                            "ticket_id"     => $ticket->id,
                            "highlight_id"  => $item,
                        ]);
                    }
                }
            }

            return true;
        });


        if ($success) {
            return Response::json([
                'message' => 'Cập nhật thành công',
                'data' => $success,
            ], 200);
        }

        return Response::json([
            'message' => 'Cập nhật thất bại',
        ], 500);
    }

    #[Post(
        uri: '/update/config/{ticket:\d+}',
        description: 'Cập nhật config vé',
    )]
    public function updateConfig(Request $request, Ticket $ticket)
    {
        $is_locked      = (int)$request->input('is_locked', 0);
        $tax_included   = (int)$request->input('tax_included', 0);
        $tax            = $request->input('tax', '');
        $arr_update = [
            'is_locked'     => $is_locked,
            'tax_included'  => $tax_included,
            'tax'           => $tax,
        ];
        ###
        $ticket_id      = (int)$request->input('ticket_id', 0);
        $ticket_objects = $request->input('ticket_objects', []);
        $success = DB::transaction(function () use ($arr_update, $ticket, $ticket_objects, $ticket_id) {
            $updated = $ticket->update($arr_update);
            if ($updated) {
                // Xóa các đối tượng cũ
                TicketObject::where('ticket_id', $ticket_id)->delete();
                $data_ticket_object = [];
                foreach ($ticket_objects as $item) {
                    $data_ticket_object[] = TicketObject::create([
                        'place_object_id'   => $item,
                        'ticket_id'         => $ticket_id,
                    ]);
                }
            }
            return [
                'data_ticket_object'    => $data_ticket_object,
                'data_place'            => $ticket,
            ];
        });

        if ($success) {
            return Response::json([
                'message' => 'Cập nhật thành công',
                'data' => $success,
            ], 200);
        }

        return Response::json([
            'message' => 'Cập nhật thất bại',
        ], 500);
    }

    #[Get(
        uri: '/app/dash',
        description: 'Dash của một địa điểm.',
    )]
    public function dash(AppDashTicketDTO $appDashTicketDTO)
    {
        $res = $this->ticketService
            ->appDashTicket(
                $appDashTicketDTO->place_id,
                Date::parse($appDashTicketDTO->date)
            );

        $place = Place::find($appDashTicketDTO->place_id);
        $place->total_price = $res['total_price'];
        $place->total_quantity = $res['total_quantity'];
        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'place' => $place
        ]);
    }

    #[Post(
        uri: '/list-price/{ticket:\d+}',
        description: 'Danh sách giá vé theo tháng'
    )]
    public function listTicketPriceMonth(Request $request, Ticket $ticket)
    {
        $ticket_id = $ticket->id ?? 0;
        if (empty($ticket_id)) {
            return Response::json([
                'message' => 'Vé không tồn tại',
            ], 404);
        }

        $year_month = $request->input('year_month', '');
        $data_price = $this->ticketPriceService->getListPricePlaceObjectByTicketId($ticket_id, $year_month);
        $arr_info   = $data_price
            ->map(function ($item) {
                return [
                    "sale_date_id"              => $item->ticket_price_id,
                    "date"                      => $item->sale_date,
                    "place_object_id"           => $item->place_object_id,
                    "quantity"                  => $item->quantity,
                    "quantity_sold"             => $item->quantity_sold,
                    "quantity_remain"           => (int)($item->quantity - $item->quantity_sold),
                    "type_week"                 => $item->type_week,
                    "is_locked"                 => $item->is_locked,
                    "price" => [
                        "price_individual"      => $item->price_individual,
                        "price_group"           => $item->price_group,
                        "price_travel_agent"    => $item->price_travel_agent,
                    ],
                    "place_object_title"        => $item->title,
                    "place_object_description"  => $item->description,
                    "is_default"                => $item->is_default,
                    "ticket_id"                 => $item->ticket_id,
                ];
            })
            ->groupBy("date");

        return Response::json([
            'message'   => 'Lấy dữ liệu thành công',
            'data'      => $arr_info,
        ], 200);
    }

    #[Post(uri: 'sort', description: 'Sắp xếp vé')]
    public function sortTicket(Request $request)
    {
        $ids = $request->ids;
        if (Ticket::sortByIds($ids)) {
            return Response::json([
                'message' => 'Cập nhật ví trí thành công'
            ]);
        }

        return Response::json([
            'message' => 'Cập nhật ví trí thất bại'
        ], 500);
    }

    #[Post(
        uri: '/permission/ticket/list',
        description: 'Danh sách quyền người bán vé',
    )]
    public function permissionTicketList(Request $request)
    {
        $lang_id        = $request->getPreferredLanguage() ?? 'vi';
        $place_id       = (int) $request->input('place_id', 0);
        $business_id    = (int) Context::get('user.business_id');

        // Lấy danh sách nhân viên
        $staff_data = Company::listStaff($business_id, $lang_id, 1);
        $list_potential = [];
        foreach ($staff_data as $key => $value) {
            $list_potential[] = [
                'title'     => $value['name'],
                'value'     => $key,
            ];
        }

        #-- Danh sách vé
        $list_ticket = Ticket::select('id as ticket_id', 'place_id', 'business_id', 'title', 'slug', 'code', 'order_no')
            ->whereNull('deleted_at')
            ->where('place_id', $place_id)
            ->where('business_id', $business_id)
            ->orderByDesc('order_no')
            ->get();
        $arr_ticket_id = $list_ticket
            ->pluck('ticket_id')
            ->toArray();
        // Data quan hệ của vé và người bán
        $list_potential_contact = $this->ticketPotentialContactService->getListPotentialContactIdByIds($arr_ticket_id);
        // Chuyển về mảng group theo ticket_id
        $map_ticket_potential = [];
        foreach ($list_potential_contact as $pc) {
            $map_ticket_potential[$pc->ticket_id][] = $pc->potential_contact_id;
        }

        #-- Ghép data
        $arr_info = [];
        foreach ($list_ticket as $ticket) {
            // clone list_potential gốc cho từng vé
            $tmp_list = [];
            foreach ($list_potential as $p) {
                $tmp = $p;
                if (
                    isset($map_ticket_potential[$ticket->ticket_id]) &&
                    in_array($p['value'], $map_ticket_potential[$ticket->ticket_id])
                ) {
                    $tmp['checked'] = true;
                } else {
                    $tmp['checked'] = false;
                }
                $tmp_list[] = $tmp;
            }
            // lọc ra các potential có checked = true
            $list_checked_titles = array_column(
                array_filter($tmp_list, fn($item) => $item['checked'] === true),
                'title'
            );
            $arr_info[] = [
                'ticket_id'      => $ticket->ticket_id,
                'place_id'       => $ticket->place_id,
                'business_id'    => $ticket->business_id,
                'title'          => $ticket->title,
                'slug'           => $ticket->slug,
                'code'           => $ticket->code,
                'order_no'       => $ticket->order_no,
                'arr_potential'  => $tmp_list,
                'list_potential' => implode(', ', $list_checked_titles),
            ];
        }

        return Response::json([
            'message'   => 'Lấy dữ liệu thành công',
            'data'      => $arr_info,
        ], 200);
    }

    #[Post(
        uri: '/permission/ticket/show',
        description: 'Phân quyền người bán vé',
    )]
    public function permissionTicketShow(Request $request)
    {
        $lang_id     = $request->getPreferredLanguage() ?? 'vi';
        $ticket_id   = (int) $request->input('ticket_id', 0);
        $user        = Context::get('user');
        $business_id = (int) ($user['business_id'] ?? 0);
        ###
        if (empty($ticket_id)) {
            return Response::json([
                'msg'     => 'error',
                'message' => 'Không tìm thấy ticket_id',
            ], 400);
        }
        if (empty($business_id)) {
            return Response::json([
                'msg'     => 'error',
                'message' => 'Không tìm thấy business_id',
            ], 400);
        }
        $result = DB::transaction(function () use ($lang_id, $ticket_id, $business_id) {
            // Kiểm tra vé có tồn tại
            $ticket = Ticket::where('id', $ticket_id)
                ->where('business_id', $business_id)
                ->whereNull('deleted_at')
                ->first();
            if (!$ticket) {
                return Response::json([
                    'msg'     => 'error',
                    'message' => 'Vé không tồn tại hoặc không thuộc doanh nghiệp',
                ], 404);
            }
            // Lấy danh sách user trong company từ API
            $staff_data = Company::listStaff($business_id, $lang_id, 1);
            $list_potential = [];
            foreach ($staff_data as $key => $value) {
                $list_potential[] = [
                    'title' => $value['name'] ?? '',
                    'value' => $key,
                ];
            }
            // Data quan hệ của 1 vé và người bán
            $list_potential_contact = $this->ticketPotentialContactService->getListPotentialContactIdById($ticket_id);
            // Mảng potential_contact_id
            $arr_potential_contact_id = $list_potential_contact
                ->pluck('potential_contact_id')
                ->map(fn($id) => (int) $id)
                ->toArray();
            // Gán checked cho từng potential
            $arr_potential = array_map(function ($p) use ($arr_potential_contact_id) {
                $p['checked'] = in_array($p['value'], $arr_potential_contact_id);
                return $p;
            }, $list_potential);
            // Lọc ra những potential có checked = true
            $list_potential = collect($arr_potential)
                ->where('checked', true)
                ->pluck('title')
                ->implode(', ');

            #-- Ghép data
            $arr_info = [
                'ticket_id'     => $ticket->id,
                'place_id'      => $ticket->place_id,
                'business_id'   => $ticket->business_id,
                'title'         => $ticket->title,
                'slug'          => $ticket->slug,
                'code'          => $ticket->code,
                'order_no'      => $ticket->order_no,
                'arr_potential' => $arr_potential,
                'list_potential' => $list_potential,
            ];
            return $arr_info;
        });
        return Response::json([
            'msg'     => 'success',
            'message' => 'Lấy dữ liệu thành công',
            'data'    => $result,
        ], 200);
    }

    #[Post(
        uri: '/permission/update',
        description: 'Phân quyền người bán vé',
    )]
    public function permissionTicketUpdate(Request $request)
    {
        $ticket_id                  = (int)$request->input('ticket_id', 0);
        $arr_potential_contact_id   = $request->input('arr_potential_contact_id', []);

        $success = DB::transaction(function () use ($ticket_id, $arr_potential_contact_id) {
            if (!empty($arr_potential_contact_id) && !empty($ticket_id)) {
                $result = [];
                TicketPotentialContact::where('ticket_id', $ticket_id)->delete();
                foreach ($arr_potential_contact_id as $item) {
                    $result[] = TicketPotentialContact::create([
                        'ticket_id'             => $ticket_id,
                        'potential_contact_id'  => $item,
                    ]);
                }
                return $result;
            }

            return Response::json([
                'message' => 'Có lỗi đã xảy ra',
            ], 500);
        });

        if ($success) {
            return Response::json([
                'message'   => 'Cập nhật thành công',
                'data'      => $success,
            ], 200);
        }
    }

    #[Post(
        uri: '/list-price-default/show/{ticket:\d+}',
        description: 'Danh sách giá vé mặc định',
    )]
    public function listPriceDefault(Ticket $ticket)
    {
        $ticket_id = $ticket->id ?? 0;

        if (!empty($ticket_id)) {
            $data_ticket_price = $this->ticketPriceService->getListPriceDefaultByTicketId($ticket_id);

            if (!$data_ticket_price->isEmpty()) {
                $arr_info = [];
                foreach ($data_ticket_price as $item) {
                    $title_type_week = TypeWeek::getArrayField($item['type_week']);
                    $arr_info[] = [
                        'ticket_price_id' => $item['ticket_price_id'],
                        'ticket_id'       => $item['ticket_id'],
                        'place_object_id' => $item['place_object_id'],
                        'sale_date'       => $item['sale_date'],
                        $title_type_week . '_price_individual_' . $item['place_object_id'] => $item['price_individual'],
                        $title_type_week . '_price_group_' . $item['place_object_id']      => $item['price_group'],
                        $title_type_week . '_price_travel_agent_' . $item['place_object_id'] => $item['price_travel_agent'],
                        'quantity'       => $item['quantity'],
                        'quantity_sold'  => $item['quantity_sold'],
                        'type_week'      => $item['type_week'],
                        'is_default'     => $item['is_default'],
                        'is_locked'      => $item['is_locked'],
                        'lang_id'        => $item['lang_id'],
                    ];
                }

                return Response::json([
                    'msg'     => 'success',
                    'message' => 'Lấy dữ liệu thành công',
                    'data'    => $arr_info,
                ], 200);
            }

            return Response::json([
                'msg'     => 'error',
                'message' => 'Không tìm thấy giá vé mặc định',
            ], 404);
        }

        return Response::json([
            'msg'     => 'error',
            'message' => 'Không tìm thấy ID vé',
        ], 400);
    }

    #[Post(
        uri: '/update/fields/{ticket:\d+}',
        description: 'Cập nhật các trường trong vé',
    )]
    public function updateField(Request $request, Ticket $ticket)
    {
        $fields = $request->all();
        unset($fields['image']);

        // Xử lý slug
        if (!empty($fields['title'])) {
            $fields['slug'] = Str::slug($fields['title']);
        }

        $updated = $ticket->update($fields);

        if ($updated) {
            return Response::json([
                'message' => 'Cập nhật thành công',
            ], 200);
        }

        return Response::json([
            'message' => 'Cập nhật thất bại',
        ], 500);
    }

    #[Post(
        uri: '/list-price/counter/staff',
        middlewares: [IdentifyCounter::class],
        description: 'Danh sách giá vé mặc định',
    )]
    public function listPriceByCounterDate(Request $request)
    {
        $lang_id              = $request->getPreferredLanguage() ?? 'vi';
        $sale_date            = $request->input('sale_date', now()->format('Y/m/d'));
        $place_id             = (int) $request->input('place_id', 0);
        $type_price           = (int) $request->input('type_price', PriceType::INDIVIDUAL->value);
        $potential_contact_id = (int) Context::get('user.user_id') ?? 0;
        $counter = Context::get('counter');

        $counter_id = (int) $counter->id;
        $place_id = $counter->place_id;
        $place = $this->placeRepository->getOne($place_id);

        // Check tồn tại staff theo quầy
        $checkStaffInCounter = $this->counterPotentialContactService->checkStaffInCounter(
            $potential_contact_id,
            $counter_id
        );
        if (!$checkStaffInCounter) {
            return Response::json([
                'msg'     => 'error',
                'message' => 'Chưa cấu hình người bán trong quầy vé',
            ], 400);
        }

        #-- Xử lý dữ liệu cho sale_date
        $sale_date_convert = Date::createFromFormat('Y/m/d', $sale_date)->format('Y-m-d');
        $sale_date_type_week = date('N', strtotime($sale_date_convert));
        // Check ngày truyền lên là đầu tuần hay cuối tuần
        $weekend = (int) $place->weekend ?? '';
        if (!empty($weekend)) {
            $arr_weekend = explode(",", $weekend);
        } else {
            $arr_weekend = [];
        }

        if (!empty($arr_weekend) && in_array($sale_date_type_week, $arr_weekend)) {
            $type_week_price = TypeWeek::WEEKKEND->value;
        } else {
            $type_week_price = TypeWeek::WEEKDAY->value;
        }

        // Danh sách vé mà staff được bán 
        $data_ticket = $this->ticketPotentialContactService->getListTicketByPotentialContactId($potential_contact_id);
        $arr_ticket_id = $data_ticket->pluck('ticket_id');

        // Giá vé theo đối tượng trong ngày
        $data_ticket_price = $this->ticketPriceService->getTicketPriceByDate(
            $arr_ticket_id,
            $sale_date_convert,
            $type_week_price
        );

        // Ghép data
        $arr_info = [];
        foreach ($data_ticket_price as $row) {
            $ticketId = $row['ticket_id'];
            $objectId = $row['place_object_id'];

            if (!isset($arr_info[$ticketId])) {
                $arr_info[$ticketId] = [
                    'ticket_id'     => $ticketId,
                    'title'         => $row['ticket_title'],
                    'code'          => $row['code'],
                    'image'         => $row['image'],
                    'tax'           => $row['tax'],
                    'tax_included'  => $row['tax_included'],
                    'objects'       => [],
                ];
            }

            switch ($type_price) {
                case PriceType::INDIVIDUAL->value:
                    $price = $row['price_individual'];
                    break;
                case PriceType::GROUP->value:
                    $price = $row['price_group'];
                    break;
                case PriceType::TRAVEL_AGENT->value:
                    $price = $row['price_travel_agent'];
                    break;
                default:
                    $price = $row['price_individual'];
                    break;
            }
            // Đã bao gồm thuế
            if ($row['tax_included']) {
                $price_after_tax = (float) $price;
                $price_before_tax = Money::getPriceBeforeTax($price_after_tax, $row['tax']);
            }
            // Chưa bao gồm thuế
            else {
                $price_before_tax = (float) $price;
                $price_after_tax = Money::getPriceAfterTax($price_before_tax, $row['tax']);
            }

            $arr_info[$ticketId]["objects"][] = [
                'place_object_id'   => $objectId,
                'title'             => $row['place_title'],
                'is_default'        => $row['is_default'],
                'ticket_price_id'   => $row['ticket_price_id'],
                'quantity'          => $row['quantity'],
                'quantity_sold'     => $row['quantity_sold'],
                'quantity_remain'   => (int)($row['quantity'] - $row['quantity_sold']),
                'type_week'         => $row['type_week'],
                'is_locked'         => $row['is_locked'],
                'price_after_tax'   => (float) $price_after_tax,
                'price_before_tax'  => (float) $price_before_tax,
                'image'             => $row['place_object_image'],
            ];
        }

        // Reset lại key của mảng để không ảnh hưởng tới kết quả hiển thị
        $arr_info = !empty($arr_info) ? array_values($arr_info) : [];

        #-- Danh sách loại khách hàng
        $arr_type_price = [];
        foreach (PriceType::cases() as $item) {
            $arr_type_price[] = [
                'value' => $item->value,
                'label' => $item->getTitle($lang_id),
            ];
        }

        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => [
                'sale_date'         => $sale_date,
                'place_id'          => $place_id,
                'data_place'        => $place,
                'data_ticket'       => $arr_info,
                'data_type_price'   => $arr_type_price,
            ]
        ], 200);
    }
}