<?php

namespace Vietiso\Modules\Booking\Controllers;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Filesystem\Facade\Filesystem;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Booking\Excels\ReportSheetExport;
use Vietiso\Modules\Booking\Services\ReportServiceInterface;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;


#[Group(
    'api/reports',
    middlewares: [AuthMiddleware::class]
)]
class ReportController
{
    public function __construct(
        protected ReportServiceInterface $reportService,
    ) { }

    #[Get(
        uri: '/dashboard',
        description: 'Sử dụng dịch vụ.'
    )]
    public function dashboard(Request $request)
    {
        $lang_id    = $request->getPreferredLanguage() ?? 'vi';
        $date_range = $request->input('date_range', '');
        if (!$date_range){
            $startDate = Carbon::now()->startOfYear();
            $endDate   = Carbon::now();
        } else {
            $dates      = explode("-", $date_range);
            // Nếu có trim($dates[0]), convert sang Date, format 'Y-m-d', ngược lại lấy ngày hiện tại
            $startDate  = trim($dates[0]) ? Date::createFromFormat('d/m/Y', trim($dates[0]))->startOfDay() : now()->startOfDay();
            // Nếu có trim($dates[1]), convert sang Date, format 'Y-m-d', ngược lại lấy ngày hiện tại
            $endDate    = trim($dates[1]) ? Date::createFromFormat('d/m/Y', trim($dates[1]))->endOfDay() : now()->endOfDay();
        }

        $place_id   = (int)$request->input('place_id', 0);

        $arr_info = $this->reportService->buildBookingReportData($startDate,$endDate,$place_id, $lang_id);

        return Response::json([
            'result'    => 'success',
            'message'   => 'Get data successfully',
            'data'      => $arr_info,
        ], 200);
    }

    #[Get(
        uri: '/export',
        description: 'Xuất báo cáo.',
        excludedMiddlewares: [AuthMiddleware::class],
    )]
    public function export(Request $request)
    {
        $lang_id = $request->getPreferredLanguage() ?? 'vi';
        $date_range = $request->input('date_range', '');
        if (!$date_range) {
            $startDate = Carbon::now()->startOfYear();
            $endDate = Carbon::now();
        } else {
            $dates = explode("-", $date_range);
            // Nếu có trim($dates[0]), convert sang Date, format 'Y-m-d', ngược lại lấy ngày hiện tại
            $startDate = trim($dates[0])
                ? Date::createFromFormat('d/m/Y', trim($dates[0]))->startOfDay()
                : Date::now()->startOfDay();
            // Nếu có trim($dates[1]), convert sang Date, format 'Y-m-d', ngược lại lấy ngày hiện tại
            $endDate = trim($dates[1])
                ? Date::createFromFormat('d/m/Y', trim($dates[1]))->endOfDay()
                : Date::now()->endOfDay();
        }

        $place_id   = (int)$request->input('place_id', 0);

        $arr_info = $this->reportService->buildBookingReportData($startDate,$endDate,$place_id, $lang_id);

        // === Payload cho exporter ===
        $builder = new ReportSheetExport([
            'from'                       => $startDate->format('Y-m-d H:i:s') ?? '',
            'to'                         => $endDate->format('Y-m-d H:i:s') ?? '',
            'place_id'                   => $place_id,
            'total_payment'              => $arr_info['total_payment'],
            'total_quantity_ticket_sold' => $arr_info['total_quantity_ticket_sold'],
            'total_customer'             => $arr_info['total_customer'],
            'payment_methods'            => $arr_info['total_payment_by_payment_method'],
            'by_counter'                 => $arr_info['total_price_quantity_by_counter'],
            'ticket_series'              => $arr_info['ticket_series'],
        ]);
        $spreadsheet = $builder->build();

        $filename  = 'booking-report-'.now()->format('Ymd-His').'.xlsx';
        $relativePath = "exports/{$filename}"; // => storage/app/public/exports/...

        // Lưu ra file tạm rồi put vào public
        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_');
        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false);
        $writer->save($tmpPath);

        // Lưu file vào thư mục đã chỉ định
        Filesystem::write($relativePath, file_get_contents($tmpPath));

        // Dọn dẹp file tạm
        @unlink($tmpPath);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        // Lấy url public
        $url = Filesystem::publicUrl($relativePath ?? '');

        return Response::json([
            'result'    => 'success',
            'message'   => 'Export data successfully',
            'data'      => [
                'url' => $url,
                'path'=> $relativePath,
            ],
        ], 200);
    }

}
