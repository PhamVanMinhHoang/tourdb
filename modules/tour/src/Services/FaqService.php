<?php

namespace Vietiso\Modules\Tour\Services;

use Vietiso\Core\Date\Date;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Tour\DTOs\FaqDTO;
use Vietiso\Modules\Tour\Models\Faq;

class FaqService extends BaseService implements FaqServiceInterface
{
    protected string $model = Faq::class;

    /**
     * Cập nhật hoặc insert faq.
     */
    public function upsertFAQ(int $faqId, FaqDTO $faqDTO): bool
    {
        if (empty($faqId)) {
            return (bool) $this->insert($faqDTO);
        }
        
        return (bool) $this->update($faqId, $faqDTO);
    }

    /**
     * Cập nhật trạng thái faq.
     */
    public function updateStatusFAQ(int $faqId, bool $status): bool
    {
        return $this->update($faqId, [
            'is_online' => $status
        ]);
    }
}