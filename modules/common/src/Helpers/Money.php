<?php

namespace Vietiso\Modules\Common\Helpers;

class Money
{
    /**
     * Lấy giá trước thuế theo giá sau thuế và tỉ lệ thuế
     */
    public static function getPriceBeforeTax(float $priceAfterTax, float $taxRate): float
    {
        return $priceAfterTax / (1 + $taxRate / 100);
    }

    /**
     * Lấy giá sau thuế theo giá trước thuế và tỉ lệ thuế
     */
    public static function getPriceAfterTax(float $priceBeforeTax, float $taxRate): float
    {
        return $priceBeforeTax * (1 + $taxRate / 100);
    }
}