<?php

namespace Vietiso\Modules\MailTemplate\Services;

use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface MailTemplateServiceInterface extends BaseServiceInterface
{
    /**
     * Check tồn tại mẫu mail theo doanh nghệp, type và ngôn ngữ
     */
    public function mailTemplateExists(int $business_id, string $type, string $langId): bool;

    /**
     * Gửi mail từ template
     */
    public function sendMailBookingTicket(array $data);

    /**
     * Gửi mail hủy thanh toán từ template
     */
    public function sendMailCancelPayment(array $data);
}