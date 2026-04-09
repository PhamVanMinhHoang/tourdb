<?php

namespace Vietiso\Modules\MailTemplate\Controllers;

use Dompdf\Dompdf;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Delete;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Symfony\Component\Mime\Address;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Coroutine\Coroutine;
use Vietiso\Core\Mail\Facade\Mail;
use Vietiso\Core\Twig\Facade\Twig;
use Vietiso\Modules\Billing\Contracts\InvoiceServiceInterface;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Common\Helpers\Company;
use Vietiso\Modules\Common\Helpers\Crypto;
use Vietiso\Modules\Common\Services\CurrencyServiceInterface;
use Vietiso\Modules\MailTemplate\DTOs\MailTemplateDTO;
use Vietiso\Modules\MailTemplate\Models\MailTemplate;
use Vietiso\Modules\MailTemplate\Models\MailTemplateSetting;
use Vietiso\Modules\MailTemplate\Services\MailTemplateServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketPriceServiceInterface;

#[Group(
    'api/mailtemplates',
    middlewares: [AuthMiddleware::class]
)]
class MailTemplateController
{
    public function __construct(
        protected MailTemplateServiceInterface $mailTemplateService,
        protected BookingServiceInterface $bookingService,
        protected CurrencyServiceInterface $currencyService,
        protected InvoiceServiceInterface $invoiceService,
        protected TicketPriceServiceInterface $ticketPriceService,
        protected BookingItemServiceInterface $bookingItemService,
    ) {}

    #[Post(
        uri: '/list',
        description: 'Danh sách mẫu mail',
    )]
    public function list(Request $request)
    {
        $lang_id        = $request->input('lang_id', 'vi');
        $keyword        = $request->input('keyword', '');
        $orderField     = $request->input('order_field', 'order_no');
        $orderBy        = $request->input('order_by', 'desc');
        $page           = (int) $request->input('page', 1);
        $per_page       = (int) $request->input('per_page', 10);
        $business_id    = (int) Context::get('user.business_id');

        $mail_template = MailTemplate::where("business_id", $business_id)
            ->where("lang_id", $lang_id);

        if (!empty($keyword)) {
            $mail_template->where('title', "%$keyword%", 'like');
        }

        $mail_template = $mail_template->orderBy($orderField, $orderBy)
            ->paginate($per_page, $page);

        // Map thêm updated_user_name 
        $list_staff = Company::listStaff($business_id, $lang_id);
        foreach ($mail_template as &$item) {
            $item->updated_user_name = $list_staff[$item->updated_user_id] ?? '';
        }

        return Response::json([
            'message'   => 'Lấy dữ liệu thành công',
            'data'      => $mail_template
        ], 200);
    }

    #[Get('/{id}')]
    public function show($id)
    {
        $item = MailTemplate::find($id);
        if (!$item || $item->deleted_at) {
            return Response::json(['message' => 'Không tìm thấy mẫu email'], 404);
        }
        return Response::json($item);
    }

    #[Post(
        uri: '/store',
        description: 'Thêm mới mẫu mail',
    )]
    public function store(MailTemplateDTO $mailTemplateDTO)
    {
        $business_id = Context::get('user.business_id');
        $mailTemplateDTO->business_id = $business_id;

        // Check trùng 
        if ($this->mailTemplateService->mailTemplateExists(
            $mailTemplateDTO->business_id,
            $mailTemplateDTO->type,
            $mailTemplateDTO->lang_id
        )) {
            return Response::json([
                'message' => 'The given data was invalid',
                'errors'  => [
                    'type' => ['Mail template with type and lang_id already exists'],
                ],
            ], 422);
        }

        $success = DB::transaction(function () use ($mailTemplateDTO) {
            return MailTemplate::create([
                ...$mailTemplateDTO,
            ]);
        });

        if ($success) {
            return Response::json([
                'message' => 'Tạo thành công',
                'data'    => $success,
            ], 201);
        }

        return Response::json([
            'message' => 'Có lỗi đã xảy ra',
        ], 500);
    }

    #[Post('/update/{mail_template:\d+}')]
    public function update(MailTemplate $mail_template, MailTemplateDTO $mailTemplateDTO)
    {
        $business_id = Context::get('user.business_id');
        $mailTemplateDTO->business_id = $business_id;

        $success = DB::transaction(function () use ($mailTemplateDTO, $mail_template) {
            $mail_template->update($mailTemplateDTO);
            return $mail_template;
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

    #[Delete('/{id}')]
    public function destroy($id)
    {
        $item = MailTemplate::find($id);
        if (!$item || $item->deleted_at) {
            return Response::json(['message' => 'Không tìm thấy'], 404);
        }
        $item->deleted_at = date('Y-m-d H:i:s');
        $item->save();
        return Response::json(['message' => 'Đã xóa thành công']);
    }

    #[Post('/restore/{id}')]
    public function restore($id)
    {
        $item = MailTemplate::find($id);
        if (!$item) {
            return Response::json(['message' => 'Không tìm thấy'], 404);
        }
        if (!$item->deleted_at) {
            return Response::json(['message' => 'Dữ liệu không thể khôi phục'], 400);
        }
        $item->deleted_at = null;
        $item->save();
        return Response::json(['message' => 'Khôi phục thành công']);
    }

    #[Delete('/permanent-delete/{id}')]
    public function permanentDelete($id)
    {
        $item = MailTemplate::find($id);
        if (!$item) {
            return Response::json(['message' => 'Không tìm thấy'], 404);
        }
        $item->delete(); // Xóa vĩnh viễn khỏi database
        return Response::json(['message' => 'Xóa vĩnh viễn thành công']);
    }

    #[Post('/sort')]
    public function sort(Request $request)
    {
        $langId = $request->input('lang_id');
        $items  = $request->input('items');

        if (empty($items) || !is_array($items)) {
            return Response::json(['message' => 'Yêu cầu không hợp lệ'], 400);
        }

        foreach ($items as $row) {
            if (empty($row['id']) || empty($row['order_no'])) {
                continue; // skip nếu thiếu dữ liệu
            }

            $query = MailTemplate::query()->where('id', $row['id']);
            if (!empty($langId)) {
                $query->where('lang_id', $langId);
            }

            $item = $query->first();
            if ($item) {
                $item->order_no = $row['order_no'];
                $item->save();
            }
        }

        return Response::json(['message' => 'Sắp xếp thành công']);
    }

    #[Post(
        '/send-test',
        excludedMiddlewares: [AuthMiddleware::class]
    )]
    public function sendTest(Request $request)
    {
        $id     = (int) $request->input('id', 0);
        $email  = $request->input('email', '');

        if (empty($email)) {
            return Response::json(['message' => 'Email test không được để trống'], 400);
        }

        // Lấy config SMTP
        $settingsCollection = MailTemplateSetting::query()->get(['key', 'value']);
        $settings       = $settingsCollection->pluck('value', 'key')->all();
        $smtpPassword   = Crypto::decrypt($settings['smtp_password']);

        // Tìm template 
        $template = MailTemplate::where('id', $id)
            ->whereNull('deleted_at')
            ->first();

        if (!$template) {
            return Response::json(['message' => 'Không tìm thấy mẫu email'], 400);
        }

        // Dùng from_name/from_email trong template, fallback sang settings nếu trống
        $fromEmail = $settings['from_email'];
        $fromName  = $template->from_name ?: $settings['from_name'];

        $mailer = Mail::from(new Address($fromEmail, $fromName))
            ->to($email)
            ->replyTo(new Address(
                $template->from_email ?: $fromEmail, // lấy from_email trong template làm reply-to
                $template->from_name ?: $fromName
            ))
            ->subject($template->subject)
            ->html($template->content);

        $transport = $mailer->getSymfonyTransport();
        $transport->setUsername($settings['smtp_username']);
        $transport->setPassword($smtpPassword);
        $mailer->defer();

        return Response::json([
            'message' => "Gửi mail test thành công",
        ], 200);
    }

    #[Post(
        uri: '/send-mail-booking-ticket',
        description: 'Gửi mail booking ticket',
    )]
    public function sendMailBookingTicket(Request $request)
    {
        $lang_id        = $request->getPreferredLanguage() ?? 'en';
        $type           = $request->input('type', 'booking_ticket');
        $booking_id     = (int)$request->input('booking_id', 0);
        $business_id    = Context::get('user.business_id');

        $data_booking   = $this->bookingService->getOne($booking_id);
        if (!$data_booking) {
            return Response::json([
                'result'    => 'error',
                'message'   => 'Booking not found',
            ], 400);
        }
        $data_invoice   = $this->invoiceService->getInvoiceByBookingId($booking_id);
        if (!$data_booking || !$data_invoice) {
            return Response::json([
                'result'    => 'error',
                'message'   => 'Invoice not found',
            ], 400);
        }
        $data_place    = $this->bookingItemService->getPlaceIdByBookingId($booking_id);
        if (!$data_booking || !$data_invoice) {
            return Response::json([
                'result'    => 'error',
                'message'   => 'Place not found',
            ], 400);
        }
        $arr_data = [
            'lang_id'       => $lang_id,
            'type'          => $type,
            'business_id'   => $business_id,
            'email'         => $data_booking->email,
            'booking_id'    => $booking_id,
            'invoice_id'    => $data_invoice->id,
            'pdf'           => $data_invoice->link_pdf,
            'place_id'      => $data_place->place_id,
        ];
        Coroutine::defer(function () use ($arr_data) {
            $this->mailTemplateService->sendMailBookingTicket($arr_data);
        });
        return Response::json([
            'result'    => 'success',
            'message'   => 'Mail sent successfully'
        ], 200);
    }

    // #[Post(
    //     uri: '/view-temp',
    //     // description: 'Gửi mail booking ticket',
    // )]
    // public function viewTemp(Request $request)
    // {
    //     return Response::view('@mail_template/booking_ticket.twig');
    // }
}
