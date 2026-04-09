<?php

namespace Vietiso\Modules\Payment\Handlers;

use Vietiso\Core\Date\Date;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Core\HttpClient\Response;
use Vietiso\Modules\Payment\Configs\PaymentConfigInterface;
use Vietiso\Modules\Payment\DTOs\PaymentStatusDTO;
use Vietiso\Modules\Payment\Enums\PaymentStatus;
use Vietiso\Modules\Payment\Exceptions\NextPayException;
use Vietiso\Modules\Payment\Handlers\PaymentHandlerInterface;

class NextPayQRHandler implements PaymentHandlerInterface
{
    /** @var NextPayQRConfig */
    protected PaymentConfigInterface $config;

    public function __construct(PaymentConfigInterface $config)
    {
        $this->config = $config;
    }

    public function pay(int $bookingId, float $amount, string $description = ''): mixed
    {
        $res = $this->sendData([
            'serviceName' => 'CREATE_QR',
            'orderId' => $bookingId,
            'amount' => $amount,
            'qrType' => 'VAQR',
            'description' => $description
        ]);

        if (
            $res->successful()
            && !empty($data = $res->json())
            && $data['resCode'] === 200
        ) {
            $resData = $this->decodeQRCodeBooking($data['resData']);
            return $resData['qrCode'];
        }

        throw new NextPayException(
            'Tạo QR NextPay thất bại.',
            !empty($data['resCode']) ? (int) $data['resCode'] : 0
        );
    }

    public function check(int $bookingId, float $amount): PaymentStatusDTO
    {
        $res = $this->sendData([
            'serviceName' => 'QR_GET_TRANSACTION_STATUS',
            'orderId' => $bookingId,
            'amount' => $amount
        ]);

        if (
            $res->successful()
            && !empty($data = $res->json())
            && $data['resCode'] === 200
        ) {
            $resData = $this->decodeQRCodeBooking($data['resData']);
            return $this->convertNextPayPaymentStatus($resData);
        }

        return new PaymentStatusDTO([
            'status' => PaymentStatus::PENDING
        ]);
    }

    public function cancel(int $bookingId, float $amount): bool
    {
        $res = $this->sendData([
            'serviceName' => 'REMOVE_QR',
            'orderId' => $bookingId,
            'muid' => $this->config->getMuid(),
            'amount' => $amount
        ]);

        return $res->successful() && !empty($data = $res->json()) && $data['resCode'] === 200;
    }

    protected function sendData(array $data): Response
    {
        return Http::baseUrl($this->config->getPaymentUrl())->post('orderQR', [
            'merchantId' => $this->config->getMerchantId(),
            'reqData' => $this->encodeDataNextpay([
                ...$data,
                'muid' => $this->config->getMuid()
            ])
        ]);
    }

    protected function encodeDataNextpay(array $data): string
    {
        return base64_encode(openssl_encrypt(
            json_encode($data),
            'AES-128-ECB',
            $this->config->getSecret(),
            OPENSSL_RAW_DATA
        ));
    }

    protected function decodeQRCodeBooking(string $rawData): array
    {
        $decode = base64_decode($rawData);
        $decode = openssl_decrypt(
            $decode,
            'AES-128-ECB',
            $this->config->getSecret(),
            OPENSSL_RAW_DATA
        );
        return json_decode($decode, true);
    }

    protected function convertNextPayPaymentStatus(array $resData): PaymentStatusDTO
    {
        if ($resData['transStatus'] == 100 || $resData['transStatus'] == 104) {
            return new PaymentStatusDTO([
                'status' => PaymentStatus::PAID,
                'transactionCode' => $resData['transCode'],
                'transactionDate' => !empty($resData['transDate'])
                    ? Date::parse($resData['transDate'])
                    : null,
            ]);
        }

        if ($resData['transStatus'] == 91) {
            return new PaymentStatusDTO([
                'status' => PaymentStatus::CANCELLED,
                'transactionCode' => $resData['transCode'] ?? null,
                'transactionDate' => !empty($resData['transDate'])
                    ? Date::parse($resData['transDate'])
                    : null,
            ]);
        }

        if ($resData['transStatus'] == 97) {
            return new PaymentStatusDTO([
                'status' => PaymentStatus::FAILED,
                'transactionCode' => $resData['transCode'] ?? null,
                'transactionDate' => !empty($resData['transDate'])
                    ? Date::parse($resData['transDate'])
                    : null,
            ]);
        }

        return new PaymentStatusDTO([
            'status' => PaymentStatus::PENDING,
            'transactionCode' => $resData['transCode'] ?? null,
            'transactionDate' => !empty($resData['transDate'])
                ? Date::parse($resData['transDate'])
                : null,
        ]);
    }
}
