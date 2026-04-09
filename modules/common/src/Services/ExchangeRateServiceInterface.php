<?php

namespace Vietiso\Modules\Common\Services;

interface ExchangeRateServiceInterface
{
    /**
     * Lấy dữ liệu tỉ giá từ cache hoặc API
     */
    public function getExchangeRates(): string;

    /**
     * Load dữ liệu từ XML vào mảng $rates
     */
    public function loadRates(): void;

    /**
     * Convert string "26,446.00" -> float 26446.00
     */
    public function parseNumber(string $number): float;

    /**
     * Convert tiền từ VNĐ sang USD hoặc ngược lại
     */
    public function convert(string $from, string $to, float $amount): float;
}
