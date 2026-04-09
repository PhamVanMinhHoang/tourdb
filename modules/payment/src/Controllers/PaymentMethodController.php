<?php

namespace Vietiso\Modules\Payment\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Payment\DTOs\Request\CashDTO;
use Vietiso\Modules\Payment\DTOs\Request\NextPayOnlineDTO;
use Vietiso\Modules\Payment\DTOs\Request\NextPayQR;
use Vietiso\Modules\Payment\DTOs\Request\NextPaySDKDTO;
use Vietiso\Modules\Payment\DTOs\Request\OnePayDTO;
use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Payment\Services\PaymentMethodServiceInterface;

#[Group(
    prefix: 'api/payment-method'
)]
class PaymentMethodController
{
    public function __construct(protected PaymentMethodServiceInterface $paymentMethodService) {}

    #[Get(
        uri: '',
        description: '
            Lấy danh sách payment của doanh nghiệp.
            Lưu ý api này có liên quan đến đồng bộ tránh sửa mất cấu trúc
        '
    )]
    public function getPaymentMethods()
    {
        $businessId = Context::get('user.business_id');
        return Response::json([
            'message' => 'Get config payment successful.',
            'configs' => $this->paymentMethodService->getPaymentMethods($businessId),
            'payment_methods' => PaymentType::toArray(),
        ]);
    }

    #[Post(
        uri: 'next-pay-qr',
        description: 'Cập nhật hoặc thêm mới cấu hình NextPay QR của doanh nghiệp.'
    )]
    public function upsertConfigNextPayQR(NextPayQR $nextPayQR)
    {
        $success = $this->paymentMethodService->upsertConfig(
            PaymentType::NEXTPAY_QR,
            $nextPayQR->toConfig()
        );
        if ($success) {
            return Response::json([
                'message' => 'Save config NextPay QR successful.'
            ]);
        }

        return Response::json([
            'message' => 'Save config NextPay QR failed.'
        ], 500);
    }

    #[Post(
        uri: 'next-pay-sdk',
        description: 'Cập nhật hoặc thêm mới cấu hình NextPay SDK của doanh nghiệp.'
    )]
    public function upsertConfigNextPaySDK(NextPaySDKDTO $nextPaySDKDTO)
    {
        $success = $this->paymentMethodService->upsertConfig(
            PaymentType::NEXTPAY_SDK,
            $nextPaySDKDTO->toConfig()
        );
        if ($success) {
            return Response::json([
                'message' => 'Save config NextPay SDK successful.'
            ]);
        }

        return Response::json([
            'message' => 'Save config NextPay SDK failed.'
        ], 500);
    }

    #[Post(
        uri: 'next-pay-online',
        description: 'Cập nhật hoặc thêm mới cấu hình NextPay online của doanh nghiệp.'
    )]
    public function upsertConfigNextPayOnline(NextPayOnlineDTO $nextPayOnlineDTO)
    {
        $success = $this->paymentMethodService->upsertConfig(
            PaymentType::NEXTPAY_ONLINE,
            $nextPayOnlineDTO->toConfig()
        );
        if ($success) {
            return Response::json([
                'message' => 'Save config NextPay online successful.'
            ]);
        }

        return Response::json([
            'message' => 'Save config NextPay online failed.'
        ], 500);
    }

    #[Post(
        uri: 'onepay',
        description: 'Cập nhật hoặc thêm mới cấu hình OnePay của doanh nghiệp.'
    )]
    public function upsertConfigOnePay(OnePayDTO $onePayDTO)
    {
        $success = $this->paymentMethodService->upsertConfig(
            PaymentType::ONEPAY,
            $onePayDTO->toConfig()
        );
        if ($success) {
            return Response::json([
                'message' => 'Save config OnePay successful.'
            ]);
        }

        return Response::json([
            'message' => 'Save config OnePay failed.'
        ], 500);
    }

    #[Post(
        uri: 'cash',
        description: 'Cập nhật hoặc thêm mới cấu hình cash của doanh nghiệp.'
    )]
    public function upsertConfigCash(CashDTO $cashDTO)
    {
        $success = $this->paymentMethodService->upsertConfig(
            PaymentType::CASH,
            $cashDTO->toConfig()
        );

        if ($success) {
            return Response::json([
                'message' => 'Save config Cash successful.'
            ]);
        }

        return Response::json([
            'message' => 'Save config Cash failed.'
        ], 500);
    }

    #[Get(
        uri: 'config/{paymentType:\d+}',
        description: 'Lấy cấu hình payment của doanh nghiệp.'
    )]
    public function getConfigNextPayQR(PaymentType $paymentType)
    {
        return Response::json([
            'message' => 'Get config payment successful.',
            'config' => $paymentType->getConfig()?->toArray() ?? []
        ]);
    }
}