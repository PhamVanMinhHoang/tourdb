<?php

namespace Vietiso\Modules\Payment\Helpers\Onepay;

use Vietiso\Modules\Payment\Enums\PaymentType;

/**
 * Dùng khi thanh toán trả góp (installment) qua thẻ tín dụng
 */
class CreateInvoiceInstallment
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

    public function cInvoiceInstallment()
    {
        $paymentConfig = PaymentType::ONEPAY->getConfig()->toArray();
        $merchantParam = [
            "vpc_Version"     => "2",
            "vpc_Command"     => "pay",
            "vpc_AccessCode"  => $this->merchantAccessCode,
            "vpc_Merchant"    => $this->merchantId,
            "vpc_Amount"      => "2000000",
            "vpc_OrderInfo"   => "Installment Order",
            "vpc_MerchTxnRef" => uniqid("INS_"),
            "vpc_ReturnURL"   => $paymentConfig['callback_url'],
            "vpc_Locale"      => "vn",
            "vpc_Currency"    => "VND",
            "vpc_PaymentType" => "INSTALLMENT",
        ];

        $util = new Util();
        ksort($merchantParam);
        $stringToHash = $util->generateStringToHash($merchantParam);
        $secureHash   = $util->generateSecureHash($stringToHash, $this->merchantHashCode);
        $merchantParam['vpc_SecureHash'] = $secureHash;

        $requestUrl = $paymentConfig['payment_url'] . '?' . http_build_query($merchantParam);

        return $requestUrl;
    }

    public function getInstallment($amount)
    {
        $paymentConfig = PaymentType::ONEPAY->getConfig()->toArray();
        $url    = $paymentConfig['query_url'] . "?amount=" . $amount;
        $util   = new Util();
        return $util->sendHttpGetWithHeader($url, []);
    }
}