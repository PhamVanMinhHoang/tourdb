<?php

namespace Vietiso\Modules\Tour\Controllers;

use Vietiso\Core\Container\Scope;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Delete;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Patch;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Common\Services\CityServiceInterface;
use Vietiso\Modules\Tour\DTOs\ActiveDTO;
use Vietiso\Modules\Tour\DTOs\ConfigAgeDTO;
use Vietiso\Modules\Tour\DTOs\DefaultGroupPriceDTO;
use Vietiso\Modules\Tour\DTOs\DepartureTypeDTO;
use Vietiso\Modules\Tour\DTOs\DepositDTO;
use Vietiso\Modules\Tour\DTOs\FaqDTO;
use Vietiso\Modules\Tour\DTOs\FinalPaymentTimeDTO;
use Vietiso\Modules\Tour\DTOs\PriceSingleRoomDTO;
use Vietiso\Modules\Tour\DTOs\SaleDateDTO;
use Vietiso\Modules\Tour\DTOs\SearchTourDTO;
use Vietiso\Modules\Tour\DTOs\ShareTourDTO;
use Vietiso\Modules\Tour\DTOs\SortItineraryDTO;
use Vietiso\Modules\Tour\DTOs\SyncTourDTO;
use Vietiso\Modules\Tour\DTOs\TourGalleryDTO;
use Vietiso\Modules\Tour\DTOs\TourGroupDTO;
use Vietiso\Modules\Tour\DTOs\TourItineraryDTO;
use Vietiso\Modules\Tour\DTOs\TourOverviewDTO;
use Vietiso\Modules\Tour\Enums\Meal;
use Vietiso\Modules\Tour\Models\Faq;
use Vietiso\Modules\Tour\Models\Tour;
use Vietiso\Modules\Tour\Models\TourGallery;
use Vietiso\Modules\Tour\Models\TourGroup;
use Vietiso\Modules\Tour\Models\TourItinerary;
use Vietiso\Modules\Tour\Models\TourSaleDate;
use Vietiso\Modules\Tour\Services\FaqServiceInterface;
use Vietiso\Modules\Tour\Services\RelatedTourServiceInterface;
use Vietiso\Modules\Tour\Services\TourCategoryServiceInterface;
use Vietiso\Modules\Tour\Services\TourGroupServiceInterface;
use Vietiso\Modules\Tour\Services\TourItineraryServiceInterface;
use Vietiso\Modules\Tour\Services\TourSaleDateServiceInterface;
use Vietiso\Modules\Tour\Services\TourSalePriceServiceInterface;
use Vietiso\Modules\Tour\Services\TourServiceInterface;

#[Group(
    prefix: 'api/tour',
    middlewares: [AuthMiddleware::class]
)]
#[Scope(Scope::SINGLETON)]
class TourController
{
    public function __construct(
        protected TourServiceInterface $tourService,
        protected FaqServiceInterface $faqService,
        protected TourItineraryServiceInterface $tourItineraryService,
        protected RelatedTourServiceInterface $relatedTourService,
        protected CityServiceInterface $cityService,
        protected TourGroupServiceInterface $tourGroupService,
        protected TourCategoryServiceInterface $tourCategoryService,
        protected TourSalePriceServiceInterface $tourSalePriceService,
        protected TourSaleDateServiceInterface $tourSaleDateService,
    ) {}

    #[Get(
        uri: 'business-tour',
        description: 'Lấy danh sách tour của doanh nghiệp.',
    )]
    public function getBusinessTours(Request $request) // Check done
    {
        $businessId = Context::get('user.business_id');
        $searchDTO = new SearchTourDTO([
            'keyword' => (string) $request->input('keyword', ''),
            'is_online' => $request->input('is_online', null),
            'number_day' => (float) $request->input('number_day', 0),
            'per_page' => (int) $request->input('per_page', 10)
        ]);
        $tours = $this->tourService->getBusinessTours($businessId, $searchDTO);
        return Response::json([
            'message' => 'Get list tours successful.',
            ...$tours->toArray(),
        ], 200);
    }

    #[Post(
        uri: '',
        description: 'Thêm mới một tour rỗng.',
    )]
    public function createTour(Request $request) // Check done
    {
        $langId = $request->getPreferredLanguage() ?? 'en';
        $tour = $this->tourService->createTourEmpty($langId);
        return Response::json([
            'message' => 'Create tour successful.',
            'id' => $tour->id,
        ], 200);
    }

    #[Delete(
        uri: '{tour:\d+}',
        description: 'Xóa tour.',
    )]
    public function deleteTour(Tour $tour) // Check done
    {
        $this->tourService->delete($tour->id);
        return Response::json([
            'message' => 'Delete tour successful.',
        ]);
    }

    #[Patch(
        uri: '{tour:\d+}/status',
        description: 'Cập nhật trạng thái của tour.',
    )]
    public function updateActiveTour(Tour $tour, ActiveDTO $activeDTO)
    {
        $this->tourService->updateIsActive($tour->id, $activeDTO);
        return Response::json([
            'message' => 'Update tour status successful.',
        ]);
    }

    #[Post(
        uri: '{tourId:\d+}/overview',
        description: 'Cập nhật hoặc thêm mới thông tin overview của tour.',
    )]
    public function updateTourOverview(int $tourId, TourOverviewDTO $tourOverviewDTO) // Check done
    {
        $tour = $this->tourService->saveOverview($tourId, $tourOverviewDTO);
        if (!empty($tour)) {
            return Response::json([
                'message' => 'Save tour overview successful.',
                'tour' => $tour
            ], 200);
        }

        return Response::json([
            'message' => 'Save overview failed.',
        ], 500);
    }

    #[Put(
        uri: '{tourId:\d+}/attribute-value',
        description: 'Cập nhật thông tin một field của tour.',
    )]
    public function updateAttributeValue(Request $request, int $tourId) // Check done
    {
        $field = (string) $request->input('field', '');
        $value = (string) $request->input('value', '');
        $this->tourService->updateAttributeValue($tourId, $field, $value);
        return Response::json([
            'message' => 'Update field successful.',
        ], 200);
    }

    #[Get('{tour:\d+}/faqs')]
    public function getFAQs(Tour $tour, Request $request) // Check done
    {
        $keywords = (string) $request->input('keywords', '');
        return Response::json([
            'message' => 'Get tour faqs successful.',
            'tour' => $tour->withFAQs($keywords)
        ]);
    }

    #[Get(
        uri: 'faq/{faq:\d+}',
        description: 'Chi tiết faq.',
    )]
    public function getDetailFaq(Faq $faq)
    {
        return Response::json([
            'message' => 'Get detail faq successful.',
            'faq' => $faq,
        ]);
    }

    #[Post(
        uri: 'faq/{faqId:\d+}',
        description: 'Cập nhật hoặc thêm mới thông tin faq của tour.',
    )]
    public function upsertFaq(int $faqId, FaqDTO $faqDTO) // Check done
    {
        $this->faqService->upsertFAQ($faqId, $faqDTO);
        return Response::json([
            'message' => 'Upsert faq successful.',
        ], 200);
    }

    #[Post(
        uri: 'faq/{faqId:\d+}/status',
        description: 'Cập nhật trạng thái của faq.',
    )]
    public function upsertStatusFaq(int $faqId, Request $request) // Check done
    {
        $is_online = (bool) $request->input('is_online', false);
        $this->faqService->updateStatusFAQ($faqId, $is_online);
        return Response::json([
            'message' => 'Update status faq successful.',
        ], 200);
    }

    #[Delete(
        uri: 'faq/{faqId:\d+}',
        description: 'Xóa thông tin faq của tour.',
    )]
    public function deleteFaq(int $faqId) // Check done
    {
        $this->faqService->delete($faqId);
        return Response::json([
            'message' => 'Delete faq successful.',
        ], 200);
    }

    #[Get(
        uri: '{tour:\d+}/itineraries',
        description: 'Danh sách hành trình của tour.',
    )]
    public function getItineraries(Tour $tour, Request $request) // Check done
    {
        $keywords = (string) $request->input('keywords', '');
        $langId = $request->getPreferredLanguage() ?? 'en';
        $tour->meals = Meal::toArray($langId);
        return Response::json([
            'message' => 'Get itineraries successful.',
            'tour' => $tour->withItineraries($keywords),
            'cities' => $this->cityService->getCities()->map(function ($city) use ($langId) {
                return [
                    'value' => $city['city_id'],
                    'label' => $langId == 'vi' ? $city['title'] : $city['title_en'],
                ];
            })
        ], 200);
    }

    #[Post(
        uri: 'itinerary/{tourItineraryId:\d+}',
        description: 'Cập nhật hoặc thêm mới thông tin hành trình của tour.',
    )]
    public function upsertItinerary(int $tourItineraryId, TourItineraryDTO $tourItineraryDTO, Request $request) // Check done
    {
        $this->tourItineraryService->upsertItinerary($tourItineraryId, $tourItineraryDTO);
        return Response::json([
            'message' => 'Upsert itinerary successful.',
        ], 200);
    }

    #[Get(
        uri: 'itinerary/{tourItinerary:\d+}',
        description: 'Chi tiết hành trình.',
    )]
    public function getItinerary(TourItinerary $tourItinerary)
    {
        return Response::json([
            'message' => 'Get itinerary successful.',
            'itinerary' => $tourItinerary
                ->withMeals()
                ->withDestinations(),
        ]);
    }

    #[Delete(
        uri: 'itinerary/{tourItineraryId:\d+}',
        description: 'Xoá hành trình của tour.',
    )]
    public function deleteItinerary(int $tourItineraryId) // Check done
    {
        $this->tourItineraryService->delete($tourItineraryId);
        return Response::json([
            'message' => 'Delete itinerary successful.',
        ], 200);
    }

    #[Get(
        uri: '{tour:\d+}/related-tours',
        description: 'Danh sách tour liên quan.',
    )]
    public function getRelatedTours(Tour $tour) // Check done
    {
        return Response::json([
            'message' => 'Get related tour successful.',
            'tour' => $tour->withRelatedTours()
        ], 200);
    }

    #[Post(
        uri: 'related-tour',
        description: 'Thêm mới tour liên quan.',
    )]
    public function addRelatedTour(Request $request) // Check done
    {
        $fromTourId = (int) $request->input('from_tour_id', 0);
        $toTourId = (int) $request->input('to_tour_id', 0);
        $this->relatedTourService->insert([
            'from_tour_id' => $fromTourId,
            'to_tour_id' => $toTourId,
        ]);
        return Response::json([
            'message' => 'Add related tour successful.',
        ], 200);
    }

    #[Delete(
        uri: 'related-tour/{relatedTourId:\d+}',
        description: 'Xoá tour liên quan.',
    )]
    public function deleteRelatedTour(int $relatedTourId) // Check done
    {
        $this->relatedTourService->delete($relatedTourId);
        return Response::json([
            'message' => 'Delete related tour successful.',
        ], 200);
    }

    #[Get(
        uri: '{tour:\d+}',
        description: 'Chi tiết tour.',
    )]
    public function getDetailTour(Tour $tour) // Check done
    {
        return Response::json([
            'message' => 'Get tour successful.',
            'tour' => $tour
                ->withTourTypes()
                ->withAttributeValue()
                ->withDepartureTypes()
                ->withFinalPaymentTimes()
                ->withVehicleTypes()
                ->withClassification()
        ]);
    }

    #[Post('{tour:\d+}/config-age')]
    public function updateConfigAge(Tour $tour, ConfigAgeDTO $configAgeDTO) // Check done
    {
        $updated = $this->tourService->updateConfigAge($tour->id, $configAgeDTO);
        if ($updated === false) {
            return Response::json([
                'message' => 'Update tour failed.',
            ]);
        }

        return Response::json([
            'message' => 'Update tour successful.',
        ], 200);
    }

    #[Get('{tour:\d+}/generate-slug')]
    public function generateSlug(Tour $tour, Request $request) // Check done
    {
        $title = (string) $request->input('title', '');
        $slug = $this->tourService->createSlug($tour->id, $title);
        return Response::json([
            'message' => 'Generate slug successful.',
            'slug' => $slug,
        ], 200);
    }

    #[Get('{tour:\d+}/galleries')]
    public function getGalleries(Tour $tour) // Check done
    {
        return Response::json([
            'message' => 'Get galleries successful.',
            'tour' => $tour->withGalleries(),
        ], 200);
    }

    #[Post('gallery/{tourGalleryId:\d+}')]
    public function upsertGallery(int $tourGalleryId, TourGalleryDTO $tourGalleryDTO) // Check done
    {
        $this->tourService->upsertGallery($tourGalleryId, $tourGalleryDTO);
        return Response::json([
            'message' => 'Upsert gallery successful.',
        ], 200);
    }

    #[Delete('gallery/{tourGallery:\d+}')]
    public function deleteGallery(TourGallery $tourGallery) // Check done
    {
        $this->tourService->deleteGallery($tourGallery->id);
        return Response::json([
            'message' => 'Delete gallery successful.',
        ], 200);
    }

    #[Get('{tour:\d+}/groups')]
    public function getTourGroups(Tour $tour) // Check done
    {
        return Response::json([
            'message' => 'Get galleries successful.',
            'tour' => $tour->withGroups(),
        ], 200);
    }

    #[Post('group/{tourGroupId:\d+}')]
    public function upsertTourGroups(int $tourGroupId, TourGroupDTO $tourGroupDTO) // Check done
    {
        $this->tourGroupService->upsertTourGroup($tourGroupId, $tourGroupDTO);
        return Response::json([
            'message' => 'Upsert tour group successful.',
        ], 200);
    }

    #[Delete('group/{tourGroup:\d+}')]
    public function deleteTourGroup(TourGroup $tourGroup) // Check done
    {
        $this->tourGroupService->delete($tourGroup->id);
        return Response::json([
            'message' => 'Delete tour group successful.',
        ], 200);
    }

    #[Patch('group/{tourGroup:\d+}/status')]
    public function updateActiveTourGroup(TourGroup $tourGroup, ActiveDTO $activeDTO) // Check done
    {
        $this->tourGroupService->updateIsActive($tourGroup->id, $activeDTO->is_active);
        return Response::json([
            'message' => 'Update active tour group successful.',
        ], 200);
    }

    #[Post(
        uri: '{tourId:\d+}/sync',
        description: 'Đồng bộ thông tin tour.',
        excludedMiddlewares: [AuthMiddleware::class],
    )]
    public function syncTour(int $tourId, SyncTourDTO $syncTourDTO) // Thếu sync địa điểm
    {
        $success = $this->tourService->sync($tourId, $syncTourDTO);
        if ($success) {
            return Response::json([
                'message' => 'Sync tour successful.',
            ], 200);
        }

        return Response::json([
            'message' => 'Sync tour failed.',
        ], 500);
    }

    #[Get(
        uri: 'categories',
        description: 'Lấy danh sách loại tour.',
        excludedMiddlewares: [AuthMiddleware::class],
    )]
    public function getListTourTypes(Request $request) // Check done
    {
        $langId = $request->getPreferredLanguage();
        return Response::json([
            'message' => 'Get list tour categories successful.',
            'tour_types' => $this->tourCategoryService->getListTourCategories($langId),
        ], 200);
    }

    #[Get(
        uri: '{tour:\d+}/categories',
        description: 'Lấy danh sách nhóm tour.',
    )]
    public function getListBusinessTourTypes(Tour $tour, Request $request) // Check done
    {
        return Response::json([
            'message' => 'Get list tour types successful.',
            'tour' => $tour->withTourCategories($request->getPreferredLanguage()),
        ], 200);
    }

    #[Post(
        uri: '{tour:\d+}/categories',
        description: 'Lưu danh sách nhóm tour.',
    )]
    public function saveTourCategories(Tour $tour, Request $request) // Check done
    {
        $success = $this->tourCategoryService->saveTourCategories($tour->id, $request->input('category_ids', []));
        if ($success) {
            return Response::json([
                'message' => 'Save tour categories successful.',
            ], 200);
        }

        return Response::json([
            'message' => 'Save tour categories failed.',
        ], 500);
    }

    #[Post(
        uri: 'sale-price',
        description: 'Lưu giá tour cho nhóm trong tour.',
    )]
    public function saveDefaultPriceForGroup(DefaultGroupPriceDTO $defaultGroupPriceDTO) // Check done
    {
        $saved = $this->tourSalePriceService->saveDefaultPriceForGroup($defaultGroupPriceDTO);
        if ($saved) {
            return Response::json([
                'message' => 'Save default prices for groups successful.',
            ], 200);
        }

        return Response::json([
            'message' => 'Save default prices for groups failed.',
        ], 500);
    }

    #[Get(
        uri: '{tour:\d+}/sale-prices',
        description: 'Lấy giá tour mặc định.',
    )]
    public function getDefaultPricesForGroups(Tour $tour)
    {
        return Response::json([
            'message' => 'Get sale prices successful.',
            'prices' => $this->tourSalePriceService->getDefaultPricesForGroups($tour->id),
        ]);
    }

    #[Get(
        uri: 'sale-dates',
        description: 'Lấy danh sách mở bán tour của doanh nghiệp.',
    )]
    public function getBusinessSaleDatesInWeb(Request $request)
    {
        $startDate = $request->input('start_date', Date::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Date::now()->endOfMonth()->format('Y-m-d'));
        $keyword = $request->input('keyword', '');

        return Response::json([
            'message' => 'Get sale dates successful.',
            'tours' => $this->tourSaleDateService->getBusinessSaleDatesInWeb(
                $keyword,
                $startDate,
                $endDate
            ),
        ]);
    }

    #[Get(
        uri: '{tour:\d+}/sale-dates',
        description: 'Lấy danh sách khởi hành tour.',
    )]
    public function getTourSaleDates(Tour $tour, Request $request)
    {
        $month = $request->input('month', Date::now()->startOfMonth()->format('Y-m'));
        $month = Date::createFromFormat('Y-m', $month);
        if (!$month) {
            $month = Date::now()->startOfMonth();
        }
        return Response::json([
            'message' => 'Get sale dates successful.',
            'prices' => $this->tourSalePriceService->getDefaultPricesForGroups($tour->id, true),
            'sale_dates' => $this->tourSaleDateService->getTourSaleDates($tour->id, $month),
        ]);
    }

    #[Post(
        uri: 'sale-dates/{tourSaleDateId:\d+}',
        description: 'Lưu thông tin khởi hành tour.',
    )]
    public function upsertSaleDate($tourSaleDateId, SaleDateDTO $saleDateDTO)
    {
        $success = $this->tourSaleDateService->upsertSaleDate($tourSaleDateId, $saleDateDTO);
        if ($success) {
            return Response::json([
                'message' => 'Upsert sale date successful.',
            ]);
        }

        return Response::json([
            'message' => 'Upsert sale date failed.',
        ], 500);
    }

    #[Get(
        uri: 'sale-dates/{tourSaleDate:\d+}',
        description: 'Lấy thông tin chi tiết khởi hành tour.',
    )]
    public function getSaleDateDetail(TourSaleDate $tourSaleDate)
    {
        return Response::json([
            'message' => 'Get sale dates successful.',
            'sale_date' => $tourSaleDate->withSalePrice()
        ]);
    }

    #[Delete(
        uri: 'sale-dates/{tourSaleDate:\d+}',
        description: 'Xóa thông tin khởi hành tour.',
    )]
    public function deleteSaleDate(TourSaleDate $tourSaleDate)
    {
        $success = $this->tourSaleDateService->delete($tourSaleDate->id);
        if ($success) {
            return Response::json([
                'message' => 'Delete sale date successful.',
            ]);
        }

        return Response::json([
            'message' => 'Delete sale date failed.',
        ], 500);
    }

    #[Patch(
        uri: '{tour:\d+}/departure-status',
        description: 'Cập nhật thái tour có ngày khởi hành hay không.',
    )]
    public function updateDepartureStatus(Tour $tour, Request $request)
    {
        $departureStatus = (bool) $request->input('departure_status', false);
        $success = $this->tourService->updateDepartureStatus($tour->id, $departureStatus);
        if ($success) {
            return Response::json([
                'message' => 'Update departure status successful.',
            ], 200);
        }

        return Response::json([
            'message' => 'Update departure status failed.',
        ], 500);
    }

    #[Post(
        uri: '{tour:\d+}/deposit',
        description: 'Lưu thông tin deposit tour.',
    )]
    public function updateDeposit(Tour $tour, DepositDTO $depositDTO)
    {
        $this->tourService->updateDeposit($tour->id, $depositDTO);
        return Response::json([
            'message' => 'Update deposit successful.',
        ]);
    }

    #[Post(
        uri: '{tour:\d+}/departure-type',
        description: 'Lưu thông tin loại khởi hành tour.',
    )]
    public function updateDepartureType(Tour $tour, DepartureTypeDTO $departureTypeDTO)
    {
        $this->tourService->updateDepartureType($tour->id, $departureTypeDTO);
        return Response::json([
            'message' => 'Update deposit successful.',
        ]);
    }

    #[Post(
        uri: '{tour:\d+}/final-payment-time',
        description: 'Lưu thông tin thời điểm thanh toán cuối tour.',
    )]
    public function updateFinalPaymentTime(Tour $tour, FinalPaymentTimeDTO $finalPaymentTimeDTO)
    {
        $this->tourService->updateFinalPaymentTime($tour->id, $finalPaymentTimeDTO);
        return Response::json([
            'message' => 'Update deposit successful.',
        ]);
    }

    #[Patch(
        uri: '{tour:\d+}/share-retail',
        description: 'Cập nhật chia sẻ tour cho khách lẻ.',
    )]
    public function shareRetail(Tour $tour, ShareTourDTO $shareTourDTO)
    {
        $this->tourService->shareTour($tour->id, 'share_retail', $shareTourDTO->share);
        return Response::json([
            'message' => 'Update share retail successful.',
        ]);
    }

    #[Patch(
        uri: '{tour:\d+}/share-agent',
        description: 'Cập nhật chia sẻ tour cho đại lý',
    )]
    public function shareAgent(Tour $tour, ShareTourDTO $shareTourDTO)
    {
        $this->tourService->shareTour($tour->id, 'share_agent', $shareTourDTO->share);
        return Response::json([
            'message' => 'Update share agent successful.',
        ]);
    }

    #[Patch(
        uri: '{tour:\d+}/share-alliance',
        description: 'Cập nhật chia sẻ tour cho liên minh.',
    )]
    public function shareAlliance(Tour $tour, ShareTourDTO $shareTourDTO)
    {
        $this->tourService->shareTour($tour->id, 'share_alliance', $shareTourDTO->share);
        return Response::json([
            'message' => 'Update share alliance successful.',
        ]);
    }

    #[Post(
        uri: '{tour:\d+}/price-single-room',
        description: 'Lưu thông tin giá tour.',
    )]
    public function savePriceSingleRoom(Tour $tour, PriceSingleRoomDTO $priceSingleRoomDTO)
    {
        $saved = $this->tourService->savePriceSingleRoom($tour->id, $priceSingleRoomDTO->price);
        if ($saved) {
            return Response::json([
                'message' => 'Save price single room successful.',
            ], 200);
        }

        return Response::json([
            'message' => 'Save price single room failed.',
        ], 500);
    }

    #[Post(
        uri: '{tour:\d+}/sort-itinerary',
        description: 'Sắp xếp itinerary tour.',
    )]
    public function sortItinerary(SortItineraryDTO $sortItineraryDTO)
    {
        $success = $this->tourItineraryService->sortItinerary($sortItineraryDTO->itinerary_ids);
        if ($success) {
            return Response::json([
                'message' => 'Sort itinerary successful.',
            ], 200);
        }

        return Response::json([
            'message' => 'Sort itinerary failed.',
        ], 500);
    }
}
