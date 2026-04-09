<?php

namespace Vietiso\Modules\Ticket\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Coroutine\Coroutine;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Date\DatePeriod;
use Vietiso\Core\Filesystem\Facade\Filesystem;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Ticket\DTOs\PlaceDTO;
use Vietiso\Modules\Ticket\Models\Place;
use Vietiso\Core\Http\File\UploadedFile;
use Vietiso\Modules\Common\Enums\TypeWeek;
use Vietiso\Modules\Common\Enums\TypeWeekDay;
use Vietiso\Modules\Common\Helpers\Money;
use Vietiso\Modules\Gallery\Services\GalleryServiceInterface;
use Vietiso\Modules\Ticket\Services\Contracts\PlaceServiceInterface;
use Vietiso\Modules\Ticket\Models\Ticket;
use Vietiso\Modules\Ticket\Models\TicketObject;
use Vietiso\Modules\Ticket\Services\PlaceObjectServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketObjectServiceInterface;
use Vietiso\Modules\Common\Enums\PriceType;
use Vietiso\Modules\Common\Enums\TypeCurrency;
use Vietiso\Modules\Common\Services\CurrencyServiceInterface;
use Vietiso\Modules\Common\Services\ExchangeRateServiceInterface;
use Vietiso\Modules\Ticket\Middlewares\ResolvePlaceDomain;
use Vietiso\Modules\Ticket\Repositories\PlaceRepositoryInterface;
use Vietiso\Modules\Ticket\Services\CounterServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketPriceServiceInterface;

#[Group(
    prefix: 'api/places',
    middlewares: [AuthMiddleware::class]
)]
class PlaceController
{
    public function __construct(
        protected GalleryServiceInterface $galleryService,
        protected PlaceObjectServiceInterface $placeObjectService,
        protected TicketObjectServiceInterface $ticketObjectService,
        protected TicketPriceServiceInterface $ticketPriceService,
        protected PlaceServiceInterface $placeService,
        protected PlaceRepositoryInterface $placeRepository,
        protected ExchangeRateServiceInterface $exchangeRateService,
        protected CurrencyServiceInterface $currencyService,
        protected CounterServiceInterface $counterService,
    ) {}

    #[Post(
        uri: '/store',
        description: 'Thêm mới điểm bán vé',
    )]
    public function store(Request $request, PlaceDTO $placeDTO)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $placeDTO->lang_id = $lang_id;

        // Xử lý slug
        if (empty($placeDTO->slug)) {
            $slug = $this->placeRepository->createSlug(0, $placeDTO->title);
            $placeDTO->slug = $slug;
        }
        // Xử lý upload ảnh "image"
        if (!empty($placeDTO->image) && $placeDTO->image instanceof UploadedFile) {
            $imagePath = $placeDTO->image->move('places/images');
            $placeDTO->image = $imagePath;
        }
        // Xử lý upload ảnh "logo"
        if (!empty($placeDTO->logo) && $placeDTO->logo instanceof UploadedFile) {
            $logoPath = $placeDTO->logo->move('places/logos');
            $placeDTO->logo = $logoPath;
        }
        // Xử lý upload ảnh "Banner"
        if (!empty($placeDTO->banner) && $placeDTO->banner instanceof UploadedFile) {
            $bannerPath = $placeDTO->banner->move('places/banners');
            $placeDTO->banner = $bannerPath;
        }

        $place = Place::create($placeDTO);
        if ($place) {
            // Tạo quầy online
            if (!empty($placeDTO->protocol_url) && !empty($placeDTO->website_url)) {
                $this->counterService->createCounterOnline($place->id);
            }

            return Response::json([
                'message' => 'Tạo thành công',
                'data' => $place
            ], 201);
        }

        return Response::json([
            'message' => 'Có lỗi đã xảy ra',
        ], 500);
    }

    #[Post(
        uri: '/info/{place:\d+}',
        description: 'Sửa điểm bán vé',
    )]
    public function info(Place $place)
    {
        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => $place
        ], 200);
    }

    #[Post(
        uri: '/update/{place:\d+}',
        description: 'Cập nhật điểm bán vé',
    )]
    public function update(Place $place, PlaceDTO $placeDTO)
    {
        // Xử lý slug
        $slug = $this->placeRepository->createSlug($place->id, $placeDTO->title);
        $placeDTO->slug = $slug;

        // Xử lý ảnh "image"
        if (!empty($placeDTO->image)) {
            if ($placeDTO->image->isValid()) {
                Filesystem::delete($place->image);
                $placeDTO->image = $placeDTO->image->move('places/images');
            }
        } else {
            // Không upload ảnh mới => giữ nguyên ảnh cũ
            unset($placeDTO->image);
        }

        // Xử lý ảnh "logo"
        if (!empty($placeDTO->logo)) {
            if ($placeDTO->logo->isValid()) {
                Filesystem::delete($place->logo);
                $placeDTO->logo = $placeDTO->logo->move('places/logos');
            }
        } else {
            unset($placeDTO->logo);
        }

        // Xử lý ảnh "Banner"
        if (!empty($placeDTO->banner)) {
            if ($placeDTO->banner->isValid()) {
                Filesystem::delete($place->banner);
                $placeDTO->banner = $placeDTO->banner->move('places/banners');
            }
        } else {
            unset($placeDTO->banner);
        }

        // Tạo quầy online
        if (!empty($placeDTO->protocol_url) && !empty($placeDTO->website_url)) {
            $this->counterService->createCounterOnline($place->id);
        }

        $updated = $place->update($placeDTO);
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
        uri: '/update/fields/{place:\d+}',
        description: 'Cập nhật các trường trong điểm bán vé',
    )]
    public function updateField(Request $request, Place $place)
    {
        $fields = $request->all();
        unset($fields['image'], $fields['logo'], $fields['banner']);

        // Xử lý slug
        if (!empty($fields['title'])) {
            $fields['slug'] = $this->placeRepository->createSlug($place->id, $fields['title']);
        }

        // Xứ lý quầy online
        if (!empty($fields['protocol_url']) && !empty($fields['website_url'])) {
            $this->counterService->createCounterOnline($place->id);
        }

        // Xử lý update điểm
        $updated = $place->update($fields);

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
        uri: '/list',
        description: 'Danh sách điểm bán vé',
    )]
    public function list(Request $request)
    {
        $business_id    = (int) Context::get('user.business_id');
        $lang_id        = $request->getPreferredLanguage() ?? 'vi';
        $keyword        = $request->input('keyword', '');
        $page           = $request->input('page', 1);
        $per_page       = $request->input('per_page', 10);
        $orderField     = $request->input('order_field', 'id');
        $orderBy        = $request->input('order_by', 'desc');

        $place = Place::whereNull('deleted_at')
            ->where("business_id", $business_id)
            ->where("lang_id", $lang_id);

        if (!empty($keyword)) {
            $place->where('title', "$keyword%", 'like');
        }

        $place = $place->orderBy($orderField, $orderBy)
            ->paginate($per_page, $page);

        return Response::json([
            'message' => 'Danh sách điểm bán vé',
            'data' => $place
        ], 200);
    }

    #[Post(
        uri: '/dash',
        description: 'Dash điểm bán vé',
    )]
    public function dash(Request $request)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $place_id = (int)$request->input('place_id', 0);
        $orderField = $request->input('order_field', 'order_no');
        $orderBy = $request->input('order_by', 'desc');

        $place = Place::whereNull('deleted_at')
            ->where("id", $place_id)
            ->where("lang_id", $lang_id)
            ->get();

        return Response::json([
            'message' => 'Dash điểm bán vé',
            'data' => [
                'place_data' => $place,
            ]
        ], 200);
    }

    #[Post(
        uri: '/list/object/{place:\d+}',
        description: 'Danh sách đối tượng của điểm bán vé',
    )]
    public function getObjectByPlaceId(Request $request, Place $place)
    {
        $place_id   = $place->id;
        if (empty($place_id)) {
            return Response::json([
                'message' => 'Điểm bán vé không tồn tại',
            ], 404);
        }
        // Danh sách đối tượng của điểm 
        $place_object = $this->placeObjectService->getObjectsByPlaceId($place_id);
        $arr_place_object = [];
        foreach ($place_object as $item) {
            $arr_place_object[] = [
                'value'     => $item['id'],
                'label'     => $item['title'],
            ];
        }

        ###
        $ticket_id = $request->input('ticket_id', 0);
        $arr_place_object_id = $options_checked = [];
        if (!empty($ticket_id)) {
            $arr_place_object_id = TicketObject::where('ticket_id', $ticket_id)
                ->pluck('place_object_id')
                ->toArray();

            ###
            foreach ($place_object as $item) {
                $options_checked[] = [
                    'value'     => $item['id'],
                    'label'     => $item['title'],
                    'checked'   => in_array($item['id'], $arr_place_object_id)
                ];
            }
        }

        return Response::json([
            'message'   => 'Danh sách option đối tượng của điểm bán vé',
            'data'      => [
                'options'           => $arr_place_object,
                'checked'           => $arr_place_object_id,    //Mảng để check cho MultiSelect 
                'options_checked'   => $options_checked,
            ],
        ], 200);
    }

    #[Post(
        uri: '/update/weekend/{place:\d+}',
        description: 'Cập nhật ngày cuối tuần điểm bán vé',
    )]
    public function updateWeekend(Request $request, Place $place)
    {
        $place_id = $place->id ?? 0;
        if (empty($place_id)) {
            return Response::json([
                'message' => 'Điểm bán vé không tồn tại',
            ], 404);
        }

        ###
        $arr_type_weekday = [];
        foreach (TypeWeekDay::cases() as $item) {
            $arr_type_weekday[] = $item->value;
        }
        $weekend = $request->input('weekend', []);
        $weekday = array_values(array_diff($arr_type_weekday, $weekend));
        $str_weekend = implode(',', $weekend);
        $str_weekday = implode(',', $weekday);
        $arr_update = [
            'weekday'   => $str_weekday,
            'weekend'   => $str_weekend,
        ];

        $updated = $place->update($arr_update);

        if ($updated) {
            return Response::json([
                'message'   => 'Cập nhật thành công',
                'data'      => $place
            ], 200);
        }

        return Response::json([
            'message' => 'Cập nhật thất bại',
        ], 500);
    }

    #[Post(
        uri: '/list-ticket-price-by-date',
        middlewares: [ResolvePlaceDomain::class],
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'Lấy full thông tin giá vé của 1 điểm trong 1 ngày trên trang online'
    )]
    public function listTicketPriceInPlaceByDate(Request $request)
    {
        $place_id = Context::get('place_id', 0);
        if (empty($place_id)) {
            return Response::json([
                'message' => 'Điểm bán vé không tồn tại',
            ], 404);
        }
        $place = Place::whereNull('deleted_at')
            ->where("id", $place_id)
            ->first();

        $data_counter = $this->counterService->getCounterOnline($place_id);
        if ($data_counter) {
            $place->counter_id = $data_counter->id ?? 0;
            $place->counter_title = $data_counter->title ?? '';
        }

        $lang_id    = $request->getPreferredLanguage() ?? 'vi';
        $sale_date  = $request->input('sale_date', '');
        $type_price = $request->input('type_price', PriceType::INDIVIDUAL->value);
        $orderField = $request->input('order_field', 'id');
        $orderBy    = $request->input('order_by', 'desc');

        #-- Chuẩn hóa ngày
        $sale_date_convert   = Date::createFromFormat('Y/m/d', $sale_date)->format('Y-m-d');
        $sale_date_type_week = date('N', strtotime($sale_date_convert));

        #-- Loại tuần (weekday/weekend)
        $arr_weekend = !empty($place->weekend) ? explode(",", $place->weekend) : [];
        $type_week_price = (!empty($arr_weekend) && in_array($sale_date_type_week, $arr_weekend))
            ? TypeWeek::WEEKKEND->value
            : TypeWeek::WEEKDAY->value;

        #-- Tất cả vé trong điểm
        $arr_ticket_id = Ticket::where('place_id', $place_id)
            ->where('is_locked', 0)
            ->whereNull('deleted_at')
            ->orderBy($orderField, $orderBy)
            ->pluck('id');

        #-- Giá vé theo ngày
        $data_ticket_price = $this->ticketPriceService->getTicketPriceByDate(
            $arr_ticket_id,
            $sale_date,
            $type_week_price
        );

        #-- Setup data tiền tệ 
        $currency_id_vnd    = TypeCurrency::CURRENCY_VND->value;
        $currency_id_usd    = TypeCurrency::CURRENCY_USD->value;
        $currency_code_vnd  = $this->currencyService->getCode($currency_id_vnd);
        $currency_code_usd  = $this->currencyService->getCode($currency_id_usd);
        $this->exchangeRateService->getExchangeRates();

        $arr_info = [];
        foreach ($data_ticket_price as $row) {
            $ticketId = $row['ticket_id'];
            $objectId = $row['place_object_id'];

            // Init ticket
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

            // Giá theo type
            $price = match ($type_price) {
                PriceType::GROUP->value        => $row['price_group'],
                PriceType::TRAVEL_AGENT->value => $row['price_travel_agent'],
                default                        => $row['price_individual'],
            };

            // Tính thuế
            if ($row['tax_included']) {
                $price_after_tax  = $price;
                $price_before_tax = Money::getPriceBeforeTax($price_after_tax, $row['tax']);
            } else {
                $price_before_tax = $price;
                $price_after_tax  = Money::getPriceAfterTax($price_before_tax, $row['tax']);
            }

            // Convert tiền tệ nếu 'en'
            if ($lang_id === 'en') {
                $price_after_tax = $this->exchangeRateService->convert(
                    $currency_code_vnd,
                    $currency_code_usd,
                    $price_after_tax
                );
                $price_before_tax = $this->exchangeRateService->convert(
                    $currency_code_vnd,
                    $currency_code_usd,
                    $price_before_tax
                );
            }

            $arr_info[$ticketId]["objects"][] = [
                'place_object_id'           => $objectId,
                'title'                     => $row['place_title'],
                'is_default'                => $row['is_default'],
                'ticket_price_id'           => $row['ticket_price_id'],
                'quantity'                  => $row['quantity'],
                'quantity_sold'             => $row['quantity_sold'],
                'quantity_remain'           => max(0, (int)($row['quantity'] - $row['quantity_sold'])),
                'type_week'                 => $row['type_week'],
                'is_locked'                 => $row['is_locked'],
                'price_before_tax'          => (float) $price_before_tax,
                'price_after_tax'           => (float) $price_after_tax,
                'image'                     => $row['place_object_image'],
            ];
        }

        #-- Reset lại key
        $arr_info = array_values($arr_info);

        #-- Danh sách loại giá
        $arr_type_price = array_map(fn($item) => [
            'value' => $item->value,
            'label' => $item->getTitle($lang_id),
        ], PriceType::cases());

        #-- Data tiền tệ
        $currency_id   = $lang_id === 'en' ? $currency_id_usd : $currency_id_vnd;
        $currency_code = $lang_id === 'en' ? $currency_code_usd : $currency_code_vnd;
        $data_currency = [
            'currency_id'     => $currency_id,
            'currency_code'   => $currency_code,
            'currency_symbol' => $this->currencyService->getSymbol($currency_id),
        ];

        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => [
                'sale_date'       => $sale_date,
                'place_id'        => $place_id,
                'data_place'      => $place,
                'data_ticket'     => $arr_info,
                'data_currency'   => $data_currency,
                'data_type_price' => $arr_type_price,
            ]
        ], 200);
    }

    #[Post(
        uri: '/list-ticket-price-min-by-date-range',
        middlewares: [ResolvePlaceDomain::class],
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'Lấy giá min của vé theo khoảng thời gian'
    )]
    public function listTicketPriceMinInPlaceByDateRange(Request $request)
    {
        $place_id = Context::get('place_id', 0);
        if (empty($place_id)) {
            return Response::json([
                'message' => 'Điểm bán vé không tồn tại',
            ], 404);
        }
        $place = Place::whereNull('deleted_at')
            ->where("id", $place_id)
            ->first();

        #-- Setup data tiền tệ 
        $currency_id_vnd    = TypeCurrency::CURRENCY_VND->value;
        $currency_id_usd    = TypeCurrency::CURRENCY_USD->value;
        $currency_code_vnd  = $this->currencyService->getCode($currency_id_vnd);
        $currency_code_usd  = $this->currencyService->getCode($currency_id_usd);
        $this->exchangeRateService->getExchangeRates();

        #-- Setup data ngày
        $lang_id            = $request->getPreferredLanguage() ?? 'vi';
        $sale_date_range    = $request->input('sale_date_range', '');
        $type_price         = $request->input('type_price', PriceType::INDIVIDUAL->value);
        $orderField         = $request->input('order_field', 'id');
        $orderBy            = $request->input('order_by', 'desc');

        #-- Setup data tiền tệ 
        $currency_id_vnd    = TypeCurrency::CURRENCY_VND->value;
        $currency_id_usd    = TypeCurrency::CURRENCY_USD->value;
        $currency_code_vnd  = $this->currencyService->getCode($currency_id_vnd);
        $currency_code_usd  = $this->currencyService->getCode($currency_id_usd);
        $this->exchangeRateService->getExchangeRates();

        #-- Setup data ngày
        [$start, $end] = explode(" - ", $sale_date_range);
        // Chuyển sang Date
        $startDate = Date::createFromFormat("Y/m/d", trim($start));
        $endDate   = Date::createFromFormat("Y/m/d", trim($end));
        // Tạo khoảng ngày
        $period = DatePeriod::create($startDate, $endDate);

        // Lấy mảng tất cả ngày kèm check đầu/ cuối tuần
        $dates = [];

        // Weekend config (ví dụ "6,7" => Thứ 7, CN)
        $weekend = $place->weekend ?? '';
        $arr_weekend = !empty($weekend) ? explode(",", $weekend) : [];

        foreach ($period as $date) {
            $sale_date_convert = $date->format('Y-m-d');
            $sale_date_type_week = (int) $date->format('N'); // 1 = Thứ 2, ... 7 = CN

            if (!empty($arr_weekend) && in_array($sale_date_type_week, $arr_weekend)) {
                $type_week_price = TypeWeek::WEEKKEND->value;
            } else {
                $type_week_price = TypeWeek::WEEKDAY->value;
            }

            $dates[] = [
                'date' => $sale_date_convert,
                'type' => $type_week_price,
            ];
        }

        // Tất cả vé trong điểm
        $arr_ticket_id = Ticket::where('place_id', $place_id)
            ->where('is_locked', 0)
            ->whereNull('deleted_at')
            ->orderBy($orderField, $orderBy)
            ->pluck('id');

        // Giá vé min  
        $data_ticket_price = [];
        $tasks = collect();
        foreach ($dates as $item) {
            $tasks->push(function () use ($arr_ticket_id, $item) {
                $result = $this->ticketPriceService->getTicketPriceMinByDate(
                    $arr_ticket_id,
                    $item['date'],
                    $item['type'],
                );
                return [
                    'sale_date' => $item['date'],
                    'price'     => $result,
                ];
            });
        }
        $results = Coroutine::batch($tasks);
        foreach ($results as $result) {
            $data_ticket_price[] = $result;
        }

        #-- Ghép data
        $arr_info = [];
        foreach ($data_ticket_price as $dayData) {
            $saleDate = $dayData['sale_date'];
            $minPrice = null;
            $minRow   = null;

            foreach ($dayData['price'] as $row) {
                switch ($type_price) {
                    case PriceType::INDIVIDUAL->value:
                        $price = $row['min_price_individual'];
                        break;
                    case PriceType::GROUP->value:
                        $price = $row['min_price_group'];
                        break;
                    case PriceType::TRAVEL_AGENT->value:
                        $price = $row['min_price_travel_agent'];
                        break;
                    default:
                        $price = $row['min_price_individual'];
                        break;
                }

                if ($minPrice === null || $price < $minPrice) {
                    $minPrice = $price;
                    $minRow   = $row;
                }
            }

            if ($minRow) {
                // Đã bao gồm thuế
                if ($minRow['tax_included']) {
                    $price_after_tax  = $minPrice;
                    $price_before_tax = Money::getPriceBeforeTax($price_after_tax, $minRow['tax']);
                }
                // Chưa bao gồm thuế
                else {
                    $price_before_tax = $minPrice;
                    $price_after_tax  = Money::getPriceAfterTax($price_before_tax, $minRow['tax']);
                }

                // Convert tiền tệ nếu 'en'
                if ($lang_id === 'en') {
                    $price_after_tax = $this->exchangeRateService->convert(
                        $currency_code_vnd,
                        $currency_code_usd,
                        $price_after_tax
                    );
                    $price_before_tax = $this->exchangeRateService->convert(
                        $currency_code_vnd,
                        $currency_code_usd,
                        $price_before_tax
                    );
                }

                $arr_info[] = [
                    'sale_date'                 => $saleDate,
                    'price_before_tax'          => $price_before_tax,
                    'price_after_tax'           => $price_after_tax,
                    'tax'                       => $minRow['tax'],
                    'tax_included'              => $minRow['tax_included'],
                ];
            } else {
                $arr_info[] = [
                    'sale_date'                 => $saleDate,
                    'price_before_tax'          => 0,
                    'price_after_tax'           => 0,
                    'tax'                       => 0,
                    'tax_included'              => 0,
                ];
            }
        }

        #-- Danh sách loại giá
        $arr_type_price = [];
        foreach (PriceType::cases() as $item) {
            $arr_type_price[] = [
                'value' => $item->value,
                'label' => $item->getTitle($lang_id),
            ];
        }

        #-- Data tiền tệ
        $currency_id   = $lang_id === 'en' ? $currency_id_usd : $currency_id_vnd;
        $currency_code = $lang_id === 'en' ? $currency_code_usd : $currency_code_vnd;
        $data_currency = [
            'currency_id'     => $currency_id,
            'currency_code'   => $currency_code,
            'currency_symbol' => $this->currencyService->getSymbol($currency_id),
        ];

        return Response::json([
            'message' => 'Lấy dữ liệu thành công',
            'data' => [
                'sale_date_range'   => $sale_date_range,
                'place_id'          => $place_id,
                'data_ticket'       => $arr_info,
                'data_currency'     => $data_currency,
                'data_type_price'   => $arr_type_price,
            ]
        ], 200);
    }

    /**
     * Danh sách booking của một điểm bán vé của business.
     * Có phân trang.
     * Có thể lọc theo: counter_id, staff_id, khoảng thời gian (theo created_at)
     * Tìm kiếm theo: id, customer full_name
     */
    #[Get(
        uri: '/{place:\d+}/list-booking',
        description: 'Danh sách booking của một điểm bán vé',
    )]
    public function listPlaceBooking(Place $place, Request $request)
    {
        $data = $request->all();
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $place_id = $place->id ?? 0;
        if (empty($place_id)) {
            return Response::json([
                'message' => 'Điểm bán vé không tồn tại',
            ], 404);
        }

        $response = $this->placeService->listPlaceBooking($place_id, $lang_id, [
            'search' => $data['search'] ?? null,
            'counter_id' => isset($data['counter_id']) ? (int) $data['counter_id'] : null,
            'staff_id' => isset($data['staff_id']) ? (int) $data['staff_id'] : null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'per_page' => (int) ($data['per_page'] ?? 10),
            'page' => (int) ($data['page'] ?? 1),
            'payment_status' => isset($data['payment_status']) ? (int) $data['payment_status'] : null,
        ]);

        return Response::json([
            'message' => 'Danh sách booking của điểm bán vé',
            'data' => $response
        ], 200);
    }
}