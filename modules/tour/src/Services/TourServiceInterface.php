<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Tour\DTOs\ActiveDTO;
use Vietiso\Modules\Tour\DTOs\ConfigAgeDTO;
use Vietiso\Modules\Tour\DTOs\DepartureTypeDTO;
use Vietiso\Modules\Tour\DTOs\DepositDTO;
use Vietiso\Modules\Tour\DTOs\FinalPaymentTimeDTO;
use Vietiso\Modules\Tour\DTOs\SearchTourDTO;
use Vietiso\Modules\Tour\DTOs\SyncTourDTO;
use Vietiso\Modules\Tour\DTOs\TourGalleryDTO;
use Vietiso\Modules\Tour\DTOs\TourOverviewDTO;
use Vietiso\Modules\Tour\Models\Tour;

interface TourServiceInterface extends BaseServiceInterface
{
    /**
     * Tạo tour rỗng mới.
     */
    public function createTourEmpty(string $langId): Tour;

    /**
     * Lấy danh sách tour của doanh nghiệp.
     */
    public function getBusinessTours(int $businessId, SearchTourDTO $searchTourDTO): Paginator;

    /**
     * Lưu overview của tour.
     */
    public function saveOverview(int $tourId, TourOverviewDTO $tourOverviewDTO): Tour|false;

    /**
     * Cập nhật attribute value của tour.
     */
    public function updateAttributeValue(int $tourId, string $field, string $value): int|false;

    /**
     * Cập nhật độ tuổi phù hợp đi tour.
     */
    public function updateConfigAge(int $tourId, ConfigAgeDTO $configAge): int|false;

    /**
     * Cập nhật hoặc thêm gallery của tour.
     */
    public function upsertGallery(int $tourGalleryId, TourGalleryDTO $tourGalleryDTO): bool;

    /**
     * Xoá gallery của tour.
     */
    public function deleteGallery(int $tourGalleryId): bool;

    /**
     * Cập nhật trạng thái của tour.
     */
    public function updateIsActive(int $tourId, ActiveDTO $activeDTO): bool;

    /**
     * Đồng bộ tour.
     */
    public function sync(int $tourId, SyncTourDTO $syncTourDTO): bool;

    /**
     * Cập nhật tour có ngày khởi hành hay không.
     */
    public function updateDepartureStatus(int $tourId, bool $departureStatus): bool;

    /**
     * Lưu thông tin deposit tour.
     */
    public function updateDeposit(int $tourId, DepositDTO $depositDTO): bool;

    /**
     * Lưu thông tin loại khởi hành tour.
     */
    public function updateDepartureType(int $tourId, DepartureTypeDTO $departureTypeDTO): bool;
    
    /**
     * Lưu thông tin thời điểm thanh toán cuối tour.
     */
    public function updateFinalPaymentTime(int $tourId, FinalPaymentTimeDTO $departureTypeDTO): bool;

    /**
     * Cập nhật thông tin chia sẻ tour.
     */
    public function shareTour(int $tourId, string $field, bool $status): bool;

    /**
     * Lưu thông tin giá tour.
     */
    public function savePriceSingleRoom(int $tourId, float $price): bool;
}