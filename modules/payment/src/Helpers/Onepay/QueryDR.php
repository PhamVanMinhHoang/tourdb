<?php

namespace Vietiso\Modules\Payment\Helpers\Onepay;

use Vietiso\Modules\Payment\Enums\PaymentType;

/**
 * Dùng check lại trạng thái giao dịch từ OnePay server.
 */
class QueryDR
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

    public function queryDRApi($vpcMerchantTxnRef)
    {
        $paymentConfig = PaymentType::ONEPAY->getConfig()->toArray();
        $merchantParam = [
            "vpc_Version"    => "2",
            "vpc_Command"    => "queryDR",
            "vpc_AccessCode" => $this->merchantAccessCode,
            "vpc_MerchTxnRef" => $vpcMerchantTxnRef,
            "vpc_Merchant"   => $this->merchantId,
            "vpc_User"       => $paymentConfig['user'],
            "vpc_Password"   => $paymentConfig['password'],
        ];

        $util = new Util();
        ksort($merchantParam);
        $stringToHash = $util->generateStringToHash($merchantParam);
        $secureHash   = $util->generateSecureHash($stringToHash, $this->merchantHashCode);

        $merchantParam['vpc_SecureHash'] = $secureHash;
        $requestUrl = $paymentConfig['query_url'];

        return $util->sendHttpPost($requestUrl, $merchantParam);
    }
}