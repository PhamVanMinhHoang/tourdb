<?php

namespace Vietiso\Modules\Common\Services;

use SimpleXMLElement;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Modules\Common\Services\BaseService;

class ExchangeRateService extends BaseService implements ExchangeRateServiceInterface
{
    public string $filePath;
    public string $url;
    public array $rates = [];

    public function __construct()
    {
        $this->filePath = base_path('xml_exchange_rate_vcb.xml');
        $this->url = "https://www.vietiso.com/xml_exchange_rate_vcb.xml";
    }

    /**
     * Lấy dữ liệu tỉ giá từ cache hoặc API
     */
    public function getExchangeRates(): string
    {
        // Nếu file chưa tồn tại hoặc quá cũ (sang ngày mới)
        if (!file_exists($this->filePath) || filemtime($this->filePath) < strtotime('today midnight')) {
            $response = Http::timeout(5)->get($this->url);

            if ($response->ok()) {
                $xml = $response->body();
                // Lưu file XML vào root
                file_put_contents($this->filePath, $xml);
            }
        }

        // Load lại rates sau khi chắc chắn file tồn tại
        $this->loadRates();

        // Trả về nội dung XML
        return file_get_contents($this->filePath);
    }

    /**
     * Load dữ liệu từ XML vào mảng $rates
     */
    public function loadRates(): void
    {
        if (!file_exists($this->filePath)) {
            throw new \Exception("File exchange rate not found: {$this->filePath}");
        }

        $xml = simplexml_load_file($this->filePath);

        if ($xml instanceof SimpleXMLElement) {
            foreach ($xml->Exrate as $rate) {
                $code = (string) $rate['CurrencyCode'];
                $this->rates[$code] = [
                    'buy'      => $this->parseNumber((string)$rate['Buy']),
                    'transfer' => $this->parseNumber((string)$rate['Transfer']),
                    'sell'     => $this->parseNumber((string)$rate['Sell']),
                ];
            }
        }
    }

    /**
     * Convert string "26,446.00" -> float 26446.00
     */
    public function parseNumber(string $number): float
    {
        $number = str_replace(',', '', $number);
        return is_numeric($number) ? (float) $number : 0.0;
    }

    /**
     * Convert tiền từ VNĐ sang USD hoặc ngược lại
     * Đổi VND sang Currentcy khác → chia cho Sell.
     * Đổi Currentcy khác sang VND → nhân với Buy.
     */
    public function convert(string $from, string $to, float $amount): float
    {
        $from = strtoupper($from);
        $to   = strtoupper($to);

        if (!isset($this->rates[$from]) && $from !== 'VND') {
            throw new \Exception("Không tìm thấy tỷ giá (from) {$from}");
        }
        if (!isset($this->rates[$to]) && $to !== 'VND') {
            throw new \Exception("Không tìm thấy tỷ giá (to) {$to}");
        }

        $result = 0.0;

        // Nếu chuyển từ VND -> currency khác
        if ($from === 'VND' && $to !== 'VND') {
            // ngân hàng bán ngoại tệ cho bạn => dùng Sell
            $result = $amount / $this->rates[$to]['sell'];
        }

        // Nếu chuyển từ currency khác -> VND
        elseif ($from !== 'VND' && $to === 'VND') {
            // ngân hàng mua ngoại tệ từ bạn => dùng Buy
            $result = $amount * $this->rates[$from]['buy'];
        }

        // Nếu chuyển giữa 2 ngoại tệ khác (VD: EUR -> USD)
        elseif ($from !== 'VND' && $to !== 'VND') {
            $vnd = $amount * $this->rates[$from]['buy']; // ngoại tệ -> VND
            $result = $vnd / $this->rates[$to]['sell'];   // VND -> ngoại tệ
        }

        // Nếu cùng loại tiền
        else {
            $result = $amount;
        }

        // Làm tròn lên 2 chữ số sau dấu phẩy
        return ceil($result * 100) / 100;
    }
}
