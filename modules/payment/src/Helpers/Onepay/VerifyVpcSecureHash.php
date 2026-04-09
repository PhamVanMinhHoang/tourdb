<?php

namespace Vietiso\Modules\Payment\Helpers\Onepay;

class VerifyVpcSecureHash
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

    public function onePayVerifySecureHash($url)
    {
        $parts         = parse_url($url);
        $queriesString = $parts['query'];
        $queriesParamMap = [];
        parse_str($queriesString, $queriesParamMap);

        $merchantHash = $queriesParamMap['vpc_SecureHash'] ?? null;
        ksort($queriesParamMap);

        $util = new Util();
        $stringToHash = $util->generateStringToHash($queriesParamMap);
        $onePayHash   = $util->generateSecureHash($stringToHash, $this->merchantHashCode);

        return [
            'merchant_hash' => $merchantHash,
            'onepay_hash'   => $onePayHash,
            'valid'         => $merchantHash === $onePayHash,
        ];
    }
}
