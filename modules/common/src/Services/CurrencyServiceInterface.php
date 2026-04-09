<?php

namespace Vietiso\Modules\Common\Services;

interface CurrencyServiceInterface
{
    /**
     * Format giá 
     *
     * @param float|int|string            
     */
    public function formatPriceNumber($price, string $lang_id): string;

    /**
     * Format giá kèm tiền tệ
     */
    public function formatPriceSymbol($price, string $lang_id, int $currency_id): string;

    /**
     * Lấy ký hiệu tiền tệ
     */
    public function getSymbol(int $currency_id): string;

    /**
     * Lấy mã tiền tệ
     */
    public function getCode(int $currency_id): string;
}
