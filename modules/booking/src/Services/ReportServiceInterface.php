<?php

namespace Vietiso\Modules\Booking\Services;

interface ReportServiceInterface
{
    public function buildBookingReportData($startDate,$endDate,$place_id, $lang_id);
}