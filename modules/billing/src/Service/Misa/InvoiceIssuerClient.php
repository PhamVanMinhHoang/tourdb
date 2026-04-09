<?php

namespace Vietiso\Modules\Billing\Service\Misa;
use DateInterval;
use Exception;
use Vietiso\Core\Cache\Facade\Cache;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Modules\Billing\Contracts\InvoiceIssuerClientInterface;

class InvoiceIssuerClient implements InvoiceIssuerClientInterface
{
    private mixed $base;
    private mixed $appid;
    private mixed $taxcode;
    private mixed $username;
    private mixed $password;

    public function __construct()
    {
        $this->base     = config('misa.base_url');
        $this->appid    = config('misa.appid');
        $this->taxcode  = config('misa.tax_code');
        $this->username = config('misa.username');
        $this->password = config('misa.password');
    }

    public function issue(
        array $invoiceData,
        int $signType = 2,
        ?array $user = null,
        ?array $publishInvoiceData = null
    ): array
    {
        if ($user) {
            // Gán thông tin người dùng (người mua) nếu có
            $invoiceData['IsSendEmail']  = true;
            $invoiceData['ReceiverName'] = $user['name'] ?? 'default name';
            $invoiceData['ReceiverEmail'] = $user['email'] ?? 'defaultemail@gmail.com';
        }

        $payload = [
            'SignType'          => $signType,   // 2 = Ký số qua HSM
            'InvoiceData'       => [$invoiceData],
            'PublishInvoiceData'=> null,
        ];

        // Gọi API của MISA để phát hành hóa đơn/vé điện tử
        // headers: Authorization: Bearer {token} + CompanyTaxCode: {taxcode}, path: invoice, method: POST, body: $payload
        $token = $this->token();
        $response = Http::baseUrl($this->base)
            ->withHeaders([
                'Content-Type'   => 'application/json',
                'Authorization'   => 'Bearer ' . $token,
                'CompanyTaxCode'  => $this->taxcode,
            ])
            ->asJson()
            ->post('invoice', $payload);

        // Nếu không thành công, ném ngoại lệ
        if ($response->failed()) {
            throw new Exception('Failed to issue invoice: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Xem hóa đơn đã phát hành
     */
    public function viewIssuedInvoice(string $transactionId): array
    {
        // Gọi API của MISA để xem hóa đơn/vé điện tử đã phát hành theo transactionId
        // Path: invoice/publishview
        // Method: POST
        // Headers: Authorization: Bearer {token} + CompanyTaxCode: {taxcode}
        // Body: ["Danh sách TransactionID"]
        // Response: {
        //    "success": true,
        //    "errorCode": null,
        //    "descriptionErrorCode": null,
        //    "errors": [],
        //    "data": "link xem hóa đơn",
        //    "customData": null
        //}
        $token = $this->token();
        $response = Http::baseUrl($this->base)
            ->withHeaders([
                'Content-Type'   => 'application/json',
                'Authorization'   => 'Bearer ' . $token,
                'CompanyTaxCode'  => $this->taxcode,
            ])
            ->asJson()
            ->post('invoice/publishview', [$transactionId]);
        // Nếu không thành công, ném ngoại lệ
        if ($response->failed()) {
            throw new Exception('Failed to view issued invoice: ' . $response->body());
        }

        return $response->json();
    }

    public function getTemplates(): array
    {
        // Gọi API của MISA để lấy danh sách mẫu hóa đơn/vé điện tử
        return []; // Thay thế bằng kết quả thực tế từ API
    }

    public function getInvoice(string $transactionId): array
    {
        // Gọi API của MISA để lấy thông tin chi tiết hóa đơn/vé điện tử theo transactionId
        return []; // Thay thế bằng kết quả thực tế từ API
    }

    public function token(): string
    {
        return Cache::remember('misa_token', new DateInterval('P7D'), function () {
            // Gọi API để lấy token từ MISA ( path: auth/token, method: POST, body: { appid, taxcode, username, password } )
            $response = Http::baseUrl($this->base)
                ->asJson()
                ->post('auth/token', [
                    'appid'    => $this->appid,
                    'taxcode'  => $this->taxcode,
                    'username' => $this->username,
                    'password' => $this->password,
                ]);

            // Nếu không thành công, ném ngoại lệ
            if ($response->failed()) {
                throw new Exception('Failed to get MISA token: ' . $response->body());
            }

            $data = $response->json();
            return $data['data'];
        });
    }
}