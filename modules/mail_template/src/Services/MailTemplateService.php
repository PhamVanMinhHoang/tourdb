<?php

namespace Vietiso\Modules\MailTemplate\Services;

use Vietiso\Core\Mail\Facade\Mail;
use Symfony\Component\Mime\Address;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Common\Helpers\Crypto;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Common\Services\CurrencyServiceInterface;
use Vietiso\Modules\MailTemplate\Models\MailTemplate;
use Vietiso\Modules\MailTemplate\Models\MailTemplateSetting;

class MailTemplateService extends BaseService implements MailTemplateServiceInterface
{
    protected string $model = MailTemplate::class;

    public function __construct(
        protected BookingServiceInterface $bookingService,
        protected CurrencyServiceInterface $currencyService,
    ) {}

    /**
     * Check tồn tại mẫu mail theo doanh nghệp, type và ngôn ngữ
     */
    public function mailTemplateExists(int $business_id, string $type, string $langId): bool
    {
        return $this->model()
            ->where('type', $type)
            ->where('business_id', $business_id)
            ->where('lang_id', $langId)
            ->exists();
    }

    /**
     * Gửi mail từ template
     */
    public function sendMailBookingTicket(array $data)
    {
        $langId         = $data['lang_id'] ?? 'en';
        $type           = $data['type'] ?? '';
        $email          = $data['email'] ?? '';
        $pdf            = ($data['pdf']  ?? '');
        $business_id    = (int)($data['business_id'] ?? 0);
        $booking_id     = (int)($data['booking_id']  ?? 0);
        $invoice_id     = (int)($data['invoice_id']  ?? 0);

        // Lấy thông tin booking
        $booking    = $this->bookingService->getOne($booking_id);
        $qr_url     = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode(Crypto::encrypt($invoice_id));
        $data_mapping   = [
            '[%booking_id%]'            => $booking['id'],
            '[%booking_name%]'          => $booking['full_name'],
            '[%booking_email%]'         => $booking['email'],
            '[%booking_phone%]'         => $booking['phone'],
            '[%booking_notes%]'         => $booking['notes'],
            '[%qr-checkin%]'            => "<img src='$qr_url' alt='QR Code' />",
            '[%e-ticket%]'              => "<a href='$pdf' target='_blank'>E-ticket</a>",
            '[%booking_total_price%]'   => $this->currencyService->formatPriceSymbol(
                $booking['total_price'],
                $langId,
                $booking['currency_id'],
            ),
        ];

        // Lấy mẫu mail
        $template = MailTemplate::where('lang_id', $langId)
            ->where('business_id', $business_id)
            ->where('type', $type)
            ->whereNull('deleted_at')
            ->first();

        // Nội dung mail, có thể thay thế các biến 
        $mail_content   = $template->content;
        $content        = str_replace(array_keys($data_mapping), array_values($data_mapping), $mail_content);

        // Lấy config SMTP
        $settingsCollection = MailTemplateSetting::query()->get(['key', 'value']);
        $settings = $settingsCollection->pluck('value', 'key')->all();
        $smtpPassword = Crypto::decrypt($settings['smtp_password']);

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
            ->html($content);

        $transport = $mailer->getSymfonyTransport();
        $transport->setUsername($settings['smtp_username']);
        $transport->setPassword($smtpPassword);
        $success = $mailer->send();
        return true;
    }

    /**
     * Gửi mail hủy thanh toán từ template
     */
    public function sendMailCancelPayment(array $data)
    {
        $langId         = $data['lang_id'] ?? 'en';
        $type           = $data['type'] ?? '';
        $email          = $data['email'] ?? '';
        $business_id    = (int)($data['business_id'] ?? 0);
        $booking_id     = (int)($data['booking_id']  ?? 0);

        // Lấy thông tin booking
        $booking    = $this->bookingService->getOne($booking_id);
        $data_mapping   = [
            '[%booking_id%]'            => $booking['id'],
            '[%booking_name%]'          => $booking['full_name'],
            '[%booking_email%]'         => $booking['email'],
            '[%booking_phone%]'         => $booking['phone'],
            '[%booking_notes%]'         => $booking['notes'],
            '[%booking_total_price%]'   => $this->currencyService->formatPriceSymbol(
                $booking['total_price'],
                $langId,
                $booking['currency_id'],
            ),
        ];

        // Lấy mẫu mail
        $template = MailTemplate::where('lang_id', $langId)
            ->where('business_id', $business_id)
            ->where('type', $type)
            ->whereNull('deleted_at')
            ->first();

        // Nội dung mail, có thể thay thế các biến 
        $mail_content   = $template->content;
        $content        = str_replace(array_keys($data_mapping), array_values($data_mapping), $mail_content);

        // Lấy config SMTP
        $settingsCollection = MailTemplateSetting::query()->get(['key', 'value']);
        $settings = $settingsCollection->pluck('value', 'key')->all();
        $smtpPassword = Crypto::decrypt($settings['smtp_password']);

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
            ->html($content);

        $transport = $mailer->getSymfonyTransport();
        $transport->setUsername($settings['smtp_username']);
        $transport->setPassword($smtpPassword);
        $success = $mailer->send();
        return true;
    }
}