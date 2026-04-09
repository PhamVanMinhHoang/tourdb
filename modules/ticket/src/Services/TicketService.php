<?php

namespace Vietiso\Modules\Ticket\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Filesystem\Facade\Filesystem;
use Vietiso\Core\Twig\Facade\Twig;
use Vietiso\Modules\Booking\Enums\TypeService;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Common\Helpers\Crypto;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Common\Services\CurrencyServiceInterface;
use Vietiso\Modules\Payment\Services\PaymentServiceInterface;
use Vietiso\Modules\Ticket\Models\Ticket;
use Vietiso\Modules\Ticket\Repositories\PlaceRepositoryInterface;

class TicketService extends BaseService implements TicketServiceInterface
{
    protected string $model = Ticket::class;
    public function __construct(
        protected BookingServiceInterface $bookingService,
        protected PlaceRepositoryInterface $placeRepository,
        protected BookingItemServiceInterface $bookingItemService,
        protected CurrencyServiceInterface $currencyService,
        protected PaymentServiceInterface $paymentService,
    ) {}

    public function appDashTicket(int $placeId, Date $date)
    {
        $ticketPriceIds = $this->model()
            ->join('ticket_prices', 'tickets.id', 'ticket_prices.ticket_id')
            ->where('tickets.place_id', $placeId)
            ->where('sale_date', $date->format('Y-m-d'), '>=')
            ->select('ticket_prices.id')
            ->pluck('id')
            ->toArray();
        return $this->bookingService->getDailyBookedAmountByService(
            TypeService::TICKET,
            $ticketPriceIds,
            $date
        );
    }

    public function generateTicketCode(): string
    {
        $prefix = 'TK';
        $randomPart = strtoupper(substr(uniqid(), -3));
        return $prefix . '-' . $randomPart;
    }

    public function checkTicketCodeExists(array $ticketDTO): bool
    {
        return $this->model()
            ->where('code', $ticketDTO['code'])
            ->where('place_id', $ticketDTO['place_id'])
            ->exists();
    }

    /**
     * Generate PDF vé điện tử
     */
    public function generatePdf(array $data): string
    {
        $business_id    = (int) ($data['business_id'] ?? 0);
        $booking_id     = (int) ($data['booking_id']  ?? 0);
        $invoice_id     = (int) ($data['invoice_id']  ?? 0);
        $place_id       = (int) ($data['place_id']  ?? 0);

        Context::put('user.business_id', $business_id);
        $path_font         = join_paths(dirname(__DIR__, 2), 'assets', 'fonts');
        $data_place        = $this->placeRepository->getOne($place_id);
        $data_booking      = $this->bookingService->getOne($booking_id);
        $data_booking_item = $this->bookingItemService->getBookingTicketItemsByBookingId($booking_id);
        $data_quantity     = $data_booking_item->sum('quantity');
        $data_payment      = $this->paymentService->getInfoPaymentByBookingId($booking_id);
        $qr_url            = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode(Crypto::encrypt($invoice_id));
        $symbol_currency   = $this->currencyService->getSymbol($data_booking->currency_id);

        // Render HTML từ Twig
        $html = Twig::render('@ticket/pdf.twig', [
            'data_place'        => $data_place,
            'data_booking'      => $data_booking,
            'data_booking_item' => $data_booking_item,
            'data_quantity'     => $data_quantity,
            'data_payment'      => $data_payment,
            'path_font'         => $path_font,
            'qr_url'            => $qr_url,
            'symbol_currency'   => $symbol_currency,
        ]);

        // Khởi tạo Dompdf
        $options = new Options();
        $options->set('isRemoteEnabled', true);     // nếu load ảnh qua URL
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        // Lấy raw PDF
        $output = $dompdf->output();

        // Đặt tên file PDF
        $fileName = "eticket-{$invoice_id}" . ".pdf";
        Filesystem::write("public/e-ticket/$fileName", $output);
        return Filesystem::publicUrl("public/e-ticket/$fileName");
    }
}