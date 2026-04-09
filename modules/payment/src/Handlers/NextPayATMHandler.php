<?php

namespace Vietiso\Modules\Payment\Handlers;

use Vietiso\Modules\Payment\Configs\PaymentConfigInterface;
use Vietiso\Modules\Payment\Exceptions\NextPayException;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Core\HttpClient\Response;
use Vietiso\Modules\Payment\DTOs\PaymentStatusDTO;
use Vietiso\Modules\Payment\Enums\PaymentStatus;

class NextPayATMHandler extends NextPayQRHandler
{
    public function __construct(protected PaymentConfigInterface $config) {}

    public function pay(int $bookingId, float $amount, string $description = ''): mixed
    {
        $res = $this->sendData([
            'serviceName' => 'ADD_ORDER_INFOR',
            'orderId' => $bookingId,
            'posId' => 'SP021121000142',
            'amount' => $amount,
            'description' => 'Thanh toán',
            'paymentType' => 'Other values',
            'paymentMethod' => 'CARD'
        ]);
        if (
            $res->successful()
            && !empty($data = $res->json())
            && $data['resCode'] === 200
        ) {
            return true;
        }

        throw new NextPayException(
            'Tạo yêu cầu thanh toán ATM thất bại.',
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
            'serviceName' => 'REMOVE_ORDER_INFOR',
            'orderId' => $bookingId,
            'posId' => 'SP021121000142',
            'amount' => $amount
        ]);

        return $res->successful()
            && !empty($data = $res->json())
            && $data['resCode'] === 200;
    }

    protected function sendData(array $data): Response
    {
        return Http::baseUrl('https://dev-pushpayment.nextpay.vn')->post('order', [
            'merchantId' => '50729242',
            'reqData' => $this->encodeDataNextpay($data)
        ]);
    }

    protected function encodeDataNextpay(array $data): string
    {
        return base64_encode(openssl_encrypt(
            json_encode($data),
            'AES-128-ECB',
            '1R1IDQGUlRBNFaU6',
            OPENSSL_RAW_DATA
        ));
    }
}