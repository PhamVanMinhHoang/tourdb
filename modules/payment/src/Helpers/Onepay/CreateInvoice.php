<?php

namespace Vietiso\Modules\Payment\Helpers\Onepay;

use Vietiso\Modules\Payment\Enums\PaymentType;

class CreateInvoice
{
    protected $merchantId;
    protected $merchantAccessCode;
    protected $merchantHashCode;

    public function __construct($merchantId, $merchantAccessCode, $merchantHashCode)
    {
        $this->merchantId = $merchantId;
        $this->merchantAccessCode = $merchantAccessCode;
        $this->merchantHashCode = $merchantHashCode;
    }

    /**
     * Tạo URL thanh toán OnePay
     *
     * @param array $params
     *   vpc_Amount       : số tiền ×100
     *   vpc_MerchTxnRef  : mã đơn hàng
     *   vpc_OrderInfo    : mô tả
     *   vpc_ReturnURL    : URL callback
     */
    public function cInvoice(array $params)
    {
        $paymentConfig = PaymentType::ONEPAY->getConfig()->toArray();
        $merchantParam = [
            'vpc_Version'    => '2',
            'vpc_Currency'   => 'VND',
            'vpc_Command'    => 'pay',
            'vpc_AccessCode' => $this->merchantAccessCode,
            'vpc_Merchant'   => $this->merchantId,
        ];
        $merchantParam  = array_merge($merchantParam, $params);
        ksort($merchantParam);
        $util = new Util();
        $stringToHash   = $util->generateStringToHash($merchantParam);
        $secureHash     = $util->generateSecureHash($stringToHash, $this->merchantHashCode);
        $merchantParam['vpc_SecureHash'] = $secureHash;
        $requestUrl     = $paymentConfig['payment_url'] . '?' . http_build_query($merchantParam);

        // $util->sendHttpRequest($requestUrl);
        return $requestUrl;
    }
}