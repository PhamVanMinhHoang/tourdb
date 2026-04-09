<?php

namespace Vietiso\Modules\Payment\Services;

use Vietiso\Core\App;
use Vietiso\Core\Context\Context;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Payment\Configs\OnePayConfig;
use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Payment\Helpers\Onepay\CreateInvoice;
use Vietiso\Modules\Payment\Helpers\Onepay\VerifyVpcSecureHash;

class OnepayService extends BaseService implements OnepayServiceInterface
{
    public function __construct(
        // protected PaymentMethodServiceInterface $paymentMethodService,
    ) {}

    /**
     * Tạo link thanh toán OnePay
     */
    public function createPaymentUrl(array $payload): string
    {
        $bookingId      = (int) ($payload['booking_id'] ?? 0);
        $orderRef       = 'BK_' . $bookingId . '_' . time();
        $bookingInfo    = $payload['booking_info'] ?? "Thanh toán booking #{$bookingId}";
        $amount         = (int) ($payload['amount'] ?? 0);
        $amountCents    = $amount * 100;
        $email          = $payload['email'] ?? '';
        $phone          = $payload['phone'] ?? '';
        $lang_id        = $payload['lang_id'] ?? 'en';
        $locale         = $lang_id === 'vi' ? 'vn' : 'en';
        $businessId     = (int) ($payload['business_id'] ?? 0);
        $place_id       = (int) ($payload['place_id'] ?? 0);
        $invoice_id     = (int) ($payload['invoice_id'] ?? 0);
        $payment_id     = (int) ($payload['payment_id'] ?? 0);
        $payment_method = (int) ($payload['payment_method'] ?? 0);

        $paymentConfig  = PaymentType::ONEPAY->getConfig()->toArray();
        $invoice    = new CreateInvoice(
            $paymentConfig['merchant_id'],
            $paymentConfig['access_code'],
            $paymentConfig['secure_secret']
        );

        return $invoice->cInvoice([
            'vpc_Amount'            => $amountCents,
            'vpc_MerchTxnRef'       => $orderRef,
            'vpc_OrderInfo'         => $bookingInfo,
            'vpc_ReturnURL'         => $paymentConfig['callback_url'],
            'vpc_TicketNo'          => App::service('request')->ip(),
            'vpc_Customer_Email'    => $email,
            'vpc_Customer_Phone'    => $phone,
            'vpc_Locale'            => $locale,

            'user_LangId'           => $lang_id,
            'user_BusinessId'       => $businessId,
            'user_PlaceId'          => $place_id,
            'user_InvoiceId'        => $invoice_id,
            'user_PaymentId'        => $payment_id,
            'user_PaymentMethod'    => $payment_method,
            'user_BookingId'        => $bookingId,
        ]);
    }

    /**
     * Xử lý callback từ OnePay và verify chữ ký
     */
    public function handleCallback(string $fullUrl, array $payload): array
    {
        $txnResponseCode    = $payload['vpc_TxnResponseCode'];
        $message            = $payload['vpc_Message'];

        // Trạng thái cancel
        if ($txnResponseCode === "99") {
            return [
                'success' => false,
                'status'  => 'error',
                'message' => $message,
                'data'    => $payload,
            ];
        }
        // Trạng thái success
        elseif ($txnResponseCode === "0") {
            $business_id = (int) $payload['user_BusinessId'];
            Context::put('user.business_id', $business_id);

            $paymentConfig = PaymentType::ONEPAY->getConfig()->toArray();
            $verify = new VerifyVpcSecureHash(
                $paymentConfig['merchant_id'],
                $paymentConfig['access_code'],
                $paymentConfig['secure_secret']
            );
            $verifyRes = $verify->onePayVerifySecureHash($fullUrl);

            if ($verifyRes['valid']) {
                return [
                    'success' => true,
                    'status'  => 'success',
                    'message' => $message,
                    'data'    => $payload,
                    'verify'  => $verifyRes,
                ];
            }
        }

        return [
            'success' => false,
            'status'  => 'error',
            'message' => 'Invalid status',
            'data'    => $payload,
        ];
    }

    /**
     * Check lại giao dịch vừa thanh toán
     */
    public function queryTransaction(string $merchTxnRef): array
    {
        $paymentConfig = PaymentType::ONEPAY->getConfig()->toArray();
        $params = [
            'vpc_Command'       => 'queryDR',
            'vpc_Version'       => '2',
            'vpc_MerchTxnRef'   => $merchTxnRef,
            'vpc_Merchant'      => $paymentConfig['merchant_id'],
            'vpc_AccessCode'    => $paymentConfig['access_code'],
            "vpc_User"          => $paymentConfig['user'],
            "vpc_Password"      => $paymentConfig['password'],
        ];

        // build securehash như khi thanh toán
        ksort($params);
        $stringHash = '';
        foreach ($params as $k => $v) {
            if ($v !== '') {
                $stringHash .= $k . "=" . $v . "&";
            }
        }
        $stringHash = rtrim($stringHash, "&");
        $params['vpc_SecureHash'] = strtoupper(
            hash_hmac('SHA256', $stringHash, pack('H*', $paymentConfig['secure_secret']))
        );

        // gọi OnePay API
        $ch = curl_init($paymentConfig['query_url']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            return [
                'status'  => 'error',
                'message' => "Curl error: $error",
            ];
        }
        curl_close($ch);
        // OnePay trả về query string, convert thành mảng
        parse_str($response, $output);
        return $output;
    }
}
