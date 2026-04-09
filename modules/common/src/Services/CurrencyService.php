<?php

namespace Vietiso\Modules\Common\Services;

use Vietiso\Modules\Common\Models\Currency;
use Vietiso\Modules\Common\Services\BaseService;

class CurrencyService extends BaseService implements CurrencyServiceInterface
{
    protected string $model = Currency::class;

    public function __construct() {}

    /**
     * Format giá 
     *
     * @param float|int|string            
     */
    public function formatPriceNumber($price, string $lang_id): string
    {
        // Nếu không phải số thì trả về "0"
        if (!is_numeric($price)) {
            return '0';
        }
        $decimals = ($lang_id === 'vi') ? 0 : 2;

        return (string) number_format((float) $price, $decimals, ',', '.');
    }

    /**
     * Format giá kèm tiền tệ
     */
    public function formatPriceSymbol($price, string $lang_id, int $currency_id): string
    {
        $decimals = ($lang_id === 'vi') ? 0 : 2;
        $priceFormat = number_format((float) $price, $decimals, ',', '.');
        $currency    = $this->model()::find($currency_id);

        if (!$currency) {
            return $priceFormat;
        }

        return $lang_id === 'vi'
            ? $priceFormat . $currency->symbol
            : $currency->symbol . $priceFormat;
    }

    /**
     * Lấy ký hiệu tiền tệ
     */
    public function getSymbol(int $currency_id): string
    {
        $currency = $this->model()::find($currency_id);
        return $currency ? $currency->symbol : '';
    }

    /**
     * Lấy mã tiền tệ
     */
    public function getCode(int $currency_id): string
    {
        $currency = $this->model()::find($currency_id);
        return $currency ? $currency->code : '';
    }
}
