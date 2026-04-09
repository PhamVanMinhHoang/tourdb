<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Tour\DTOs\FaqDTO;

interface FaqServiceInterface extends BaseServiceInterface
{
    /**
     * Cập nhật hoặc insert faq.
     */
    public function upsertFAQ(int $faqId, FaqDTO $faqDTO): bool;

    /**
     * Cập nhật trạng thái faq.
     */
    public function updateStatusFAQ(int $faqId, bool $status): bool;
}