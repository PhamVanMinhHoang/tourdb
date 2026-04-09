<?php

namespace Vietiso\Modules\Payment\Helpers\Onepay;

use Vietiso\Modules\Payment\Enums\PaymentType;

/**
 * Dùng cho Tokenization – nghĩa là lần đầu khách thanh toán bằng thẻ, bạn xin OnePay cấp token (thay vì lưu số thẻ)
 */
class CreateInvoiceToken
{
    private $merchantId;
    private $merchantAccessCode;
    private $merchantHashCode;

    public function __construct($merchantId, $merchantAccessCode, $merchantHashCode)
    {
        $this->merchantId        = $merchantId;
        $this->merchantAccessCode = $merchantAccessCode;
        $this->merchantHashCode   = $merchantHashCode;
    }

    public function createInvoiceAndCreateToken()
    {
        $paymentConfig = PaymentType::ONEPAY->getConfig()->toArray();
        $merchantParam = [
            "vpc_Version"     => "2",
            "vpc_Command"     => "pay",
            "vpc_AccessCode"  => $this->merchantAccessCode,
            "vpc_Merchant"    => $this->merchantId,
            "vpc_Amount"      => "1500000",
            "vpc_OrderInfo"   => "Token Order",
            "vpc_MerchTxnRef" => uniqid("TOKEN_"),
            "vpc_ReturnURL"   => $paymentConfig['callback_url'],
            "vpc_CreateToken" => "true",
            "vpc_Locale"      => "vn",
            "vpc_Currency"    => "VND",
        ];

        $util = new Util();
        ksort($merchantParam);
        $stringToHash = $util->generateStringToHash($merchantParam);
        $secureHash   = $util->generateSecureHash($stringToHash, $this->merchantHashCode);
        $merchantParam['vpc_SecureHash'] = $secureHash;

        $requestUrl = $paymentConfig['payment_url'] . '?' . http_build_query($merchantParam);

        return $requestUrl;
    }

    public function createInvoiceAndPaymentWithToken($tokenNum, $tokenExp)
    {
        $paymentConfig = PaymentType::ONEPAY->getConfig()->toArray();
        $merchantParam = [
            "vpc_Version"     => "2",
            "vpc_Command"     => "pay",
            "vpc_AccessCode"  => $this->merchantAccessCode,
            "vpc_Merchant"    => $this->merchantId,
            "vpc_Amount"      => "1500000",
            "vpc_OrderInfo"   => "Pay with Token",
            "vpc_MerchTxnRef" => uniqid("TOKENPAY_"),
            "vpc_ReturnURL"   => $paymentConfig['callback_url'],
            "vpc_TokenNum"    => $tokenNum,
            "vpc_TokenExp"    => $tokenExp,
            "vpc_Locale"      => "vn",
            "vpc_Currency"    => "VND",
        ];

        $util = new Util();
        ksort($merchantParam);
        $stringToHash = $util->generateStringToHash($merchantParam);
        $secureHash   = $util->generateSecureHash($stringToHash, $this->merchantHashCode);
        $merchantParam['vpc_SecureHash'] = $secureHash;

        $requestUrl = $paymentConfig['payment_url'] . '?' . http_build_query($merchantParam);

        return $requestUrl;
    }
}