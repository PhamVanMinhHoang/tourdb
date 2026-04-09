<?php

namespace Vietiso\Modules\Billing\Contracts;


interface InvoiceBuilderInterface
{
    /**
     * Xây InvoiceData theo yêu cầu (đủ tổng & cột bắt buộc).
     *
     * @param  array   $items        Mảng chi tiết hàng hóa/dịch vụ: [
     *  [
     *   'item_type'      => 1,                // (1: thường, 3: chiết khấu tổng,...)
     *  'name'           => 'Vé người lớn',
     *  'unit'           => 'Vé',
     *  'qty'            => 2,
     *  'unit_price_oc'  => 100000,          // đơn giá nguyên tệ
     *  'discount_oc'    => 10000,           // chiết khấu dòng (itemType=1)
     *  'vat_rate_name'  => '10%' | '8%' | '0%' | 'KCT' | 'KKNT' | 'KHAC',
     *  ], ...
     * ]
     * @param  array   $general_data         Tùy chọn: [
     *   'invSeries' => '5C25GYY',
     *   'invoiceName' => 'Vé dịch vụ in sẵn mệnh giá' | 'Hóa đơn GTGT',
     *   'currencyCode' => 'VND',
     *   'exchangeRate' => 1.0,
     * ]
     * @return array  InvoiceData (đẩy vào "InvoiceData" của payload POST /invoice)
     */

    public function buildForPayment(array $general_data, array $items): array;
}