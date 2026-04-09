<?php

namespace Vietiso\Modules\Billing\Service\Misa;

use NumberFormatter;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Billing\Contracts\InvoiceBuilderInterface;

class InvoiceBuilder implements InvoiceBuilderInterface
{
    /**
     * Xây InvoiceData theo yêu cầu AIO (đủ tổng & cột bắt buộc).
     *
     * @param  array   $items        Mảng chi tiết hàng hóa/dịch vụ: [
     *   [
     *     'item_type'      => 1,          // 1: thường
     *     'name'           => 'Vé người lớn',
     *     'unit'           => 'Gói',
     *     'qty'            => 2,
     *     'unit_price_oc'  => 1000000,      // đơn giá nguyên tệ
     *     'discount_oc'    => 0,            // chiết khấu dòng (itemType=1)
     *     'vat_rate_name'  => '10%'|'8%'|'0%'|'KCT',
     *   ], ...
     * ]
     * @param  array  $general_data : [
     *   'invSeries' => '5C25GYY',
     *   'invoiceName' => 'Vé dịch vụ in sẵn mệnh giá' | 'Hóa đơn GTGT',
     *   'currencyCode' => 'VND',
     *   'exchangeRate' => 1.0,
     * ]
     * @return array  InvoiceData (đẩy vào "InvoiceData" của payload POST /invoice)
     */
    public function buildForPayment(array $general_data, array $items): array
    {
        // Thông tin chung
        $invSeries     = $general_data['invSeries'];
        $invoiceName   = $general_data['invoiceName']  ?? 'Hóa đơn GTGT';
        $currency      = $general_data['currencyCode'] ?? config('misa.currency_code', 'VND');
        $exRate        = (float) ($general_data['exchangeRate'] ?? config('misa.exchange_rate', 1));
        $totalAmountOC = (float) ($general_data['total_price'] ?? 0);     // tổng thanh toán (nguyên tệ - OC): lấy từ Booking
        $dec           = config('misa.decimals');

        // Thông tin thiết lập làm tròn tiền trên hóa đơn (OptionUserDefined); lấy từ config misa.decimals
        $optionUserDefined = [
            'MainCurrency'               => $currency,
            'QuantityDecimalDigits'      => (string) $dec['QuantityDecimalDigits'],
            'UnitPriceOCDecimalDigits'   => (string) $dec['UnitPriceOCDecimalDigits'],
            'AmountOCDecimalDigits'      => (string) $dec['AmountOCDecimalDigits'],
            'AmountDecimalDigits'        => (string) $dec['AmountDecimalDigits'],
            'CoefficientDecimalDigits'   => (string) $dec['CoefficientDecimalDigits'],
            'ExchangRateDecimalDigits'   => (string) $dec['ExchangRateDecimalDigits'],
        ];

        $lineNo = 1;
        $sortNo = 1;
        $clock  = 1;

        $detail = [];
        $has8Percent = false;

        // Các biến tổng hợp (nguyên tệ - OC)
        $sumAmountOC_item1     = 0;  // Sum(AmountOC, itemType=1)
        $sumAmountOC_item3     = 0;  // Sum(AmountOC, itemType=3)  (chiết khấu tổng)
        $sumDiscOC_item1       = 0;  // Sum(DiscountAmountOC, itemType=1)

        $sumAmountWithoutVATOC_item1 = 0; // Sum(AmountWithoutVATOC, itemType=1)
        $sumAmountWithoutVATOC_item3 = 0; // Sum(AmountWithoutVATOC, itemType=3)

        $sumVatOC_item1        = 0;  // Sum(VATAmountOC, itemType=1)
        $sumVatOC_item3        = 0;  // Sum(VATAmountOC, itemType=3)

        foreach ($items as $row) {
            $type      = (int) ($row['item_type'] ?? 1);
            $qty       = (int) ($row['qty'] ?? 1);
            $unitPrice = (int) round($row['unit_price_oc'] ?? 0);
            $discLine  = (int) round($row['discount_oc'] ?? 0); // chiết khấu dòng (itemType=1)
            $vatName   = (string) ($row['vat_rate_name'] ?? '0%');
            $name      = (string) ($row['name'] ?? 'Hàng hóa/dịch vụ');
            $unitName  = $row['unit'] ?? 'Gói';

            if ($vatName === '8%') $has8Percent = true;

            // AmountOC = Quantity * UnitPrice (NGUYÊN TỆ)
            $amountOC = ($type === 3)
                ? (int) round($unitPrice) // với dòng chiết khấu tổng, unitPriceOC chính là số tiền chiết khấu (âm)
                : (int) round($qty * $unitPrice);

            // DiscountRate = Chiết khấu dòng (%): chỉ dùng cho dòng itemType=1 (chiết khấu gắn dòng)
            // DiscountRate = Chiết khấu dòng (%) = DiscountAmountOC/AmountOC*100
            // (nếu AmountOC=0 thì DiscountRate=0)
            $discountRate = ($type === 1 && $amountOC != 0) ? round($discLine / $amountOC * 100, 2) : 0;

            // DiscountAmountOC: chỉ dùng cho dòng itemType=1 (chiết khấu gắn dòng)
            // DiscountAmountOC = Thành tiền sau chiết khấu: (nguyên tệ) = AmountOC*discountRate/100
            $discountAmountOC = ($type === 1)
                ? $discLine
                : 0;

            // Thành tiền SAU chiết khấu - nguyên tệ
            $amountWithoutVatOC = $amountOC - $discountAmountOC;

            // VATAmountOC
            $vatPercent = $this->parseVatPercent($vatName); // 10|8|0|null(KCT)
            $vatAmountOC = 0;
            if (is_numeric($vatPercent)) {
                $vatAmountOC = (int) round($amountWithoutVatOC * $vatPercent / 100);
            }

            // Bản quy đổi (Amount, AmountWithoutVAT, VATAmount)
            $amount              = (int) round($amountOC * $exRate);
            $amountWithoutVAT    = (int) round($amountWithoutVatOC * $exRate);
            $vatAmount           = (int) round($vatAmountOC * $exRate);

            // Cộng dồn theo định nghĩa MISA
            if ($type === 1) {
                $sumAmountOC_item1           += $amountOC;
                $sumDiscOC_item1             += $discountAmountOC;
                $sumAmountWithoutVATOC_item1 += $amountWithoutVatOC;
                $sumVatOC_item1              += $vatAmountOC;
            } elseif ($type === 3) {
                $sumAmountOC_item3           += $amountOC;
                $sumAmountWithoutVATOC_item3 += $amountWithoutVatOC;
                $sumVatOC_item3              += $vatAmountOC;
            }

            // Dòng chi tiết gửi lên MISA
            $detail[] = [
                'ItemType'           => $type,                         // (1: thường, 3: chiết khấu,...)
                'LineNumber'         => $lineNo++,
                'SortOrder'          => ($type === 3 || $type === 4) ? null : $sortNo++,
                'ClockOrder'         => $clock++,

                'ItemName'           => $name,
                'UnitName'           => $unitName,
                'Quantity'           => $qty,

                'AmountOC'           => $amountOC,                    // trước thuế, trước CK - OC
                'Amount'             => $amount,                      // quy đổi
                'DiscountRate'       => $discountRate,                // CK dòng (%)
                'DiscountAmountOC'   => $discountAmountOC,            // CK dòng (chỉ itemType=1)
                'AmountWithoutVATOC' => $amountWithoutVatOC,          // sau CK - OC
                'AmountWithoutVAT'   => $amountWithoutVAT,            // sau CK - quy đổi

                // Thuế VAT: Bắt buộc với hóa đơn GTGT
                'VATRateName'        => $vatName,
                'VATAmountOC'        => $vatAmountOC,
                'VATAmount'          => $vatAmount,
            ];
        }

        // ===== TỔNG HỢP THEO ĐỊNH NGHĨA MISA =====
        // Tổng tiền bán hàng (chưa thuế, chưa CK)
        $totalSaleAmountOC = $sumAmountOC_item1 - $sumAmountOC_item3;
        $totalSaleAmount   = (int) round($totalSaleAmountOC * $exRate);

        // Tổng chiết khấu
        $totalDiscountAmountOC = $sumDiscOC_item1 + $sumAmountOC_item3;
        $totalDiscountAmount   = (int) round($totalDiscountAmountOC * $exRate);

        // Tổng sau CK, chưa VAT
        $totalWithoutVatOC = $sumAmountWithoutVATOC_item1 - $sumAmountWithoutVATOC_item3;
        $totalWithoutVat   = (int) round($totalWithoutVatOC * $exRate);

        // Tổng VAT
        $totalVatOC = $sumVatOC_item1 - $sumVatOC_item3;
        $totalVat   = (int) round($totalVatOC * $exRate);

        // Tổng thanh toán
        $total   = (int) round($totalAmountOC * $exRate);

        // ===== LẮP VÀO INVOICEDATA =====
        $invoiceData = [
            'RefID'              => $general_data['ref_id'],
            'InvSeries'          => $invSeries,
            'InvDate'            => Date::now()->format('Y-m-d'),
            'InvoiceName'        => $invoiceName,
            'CurrencyCode'       => $currency,
            'ExchangeRate'       => $exRate,
            'PaymentMethodName'  => $general_data['paymentMethodName'],
            'IsInvoiceSummary'   => false,

            // Buyer (lấy từ Booking)
            'BuyerLegalName'     => $general_data['business_name'],
            'BuyerTaxCode'       => $general_data['business_tax_code'],
            'BuyerAddress'       => $general_data['business_address'],
            'BuyerEmail'         => $general_data['business_email'],

            // ====== Các tổng bắt buộc theo yêu cầu ======
            'TotalSaleAmountOC'          => $totalSaleAmountOC,
            'TotalSaleAmount'            => $totalSaleAmount,

            'TotalDiscountAmountOC'      => $totalDiscountAmountOC,
            'TotalDiscountAmount'        => $totalDiscountAmount,

            'TotalAmountWithoutVATOC'    => $totalWithoutVatOC,
            'TotalAmountWithoutVAT'      => $totalWithoutVat,

            'TotalVATAmountOC'           => $totalVatOC,
            'TotalVATAmount'             => $totalVat,

            'TotalAmountOC'              => $totalAmountOC,
            'TotalAmount'                => $total,

            // Số tiền bằng chữ (theo tổng thanh toán)
            'TotalAmountInWords'         => $this->toWordsVi($total) . ' đồng',

            // Cờ thuế suất 8% (Nghị định 43)
            'IsTaxReduction43'           => $has8Percent,

            // ====== Decimal-digit meta ======
            'OptionUserDefined' => $optionUserDefined,

            // Chi tiết
            'OriginalInvoiceDetail' => $detail,
        ];

        return $invoiceData;
    }

    private function parseVatPercent(string $vatRateName): ?int
    {
        $t = trim(mb_strtoupper($vatRateName));
        if ($t === 'KCT' || $t === 'KKNT' || $t === 'KHAC' || $t === 'K0%') return null;
        // match '10%' / '8%' / '0%'
        if (preg_match('/^(\d+)\%$/', $t, $m)) {
            return (int) $m[1];
        }
        return null;
    }

    private function toWordsVi(int $amount): string
    {
        $fmt = new NumberFormatter('vi_VN', NumberFormatter::SPELLOUT);
        $w = $fmt->format($amount);
        return mb_convert_case($w, MB_CASE_TITLE, 'UTF-8');
    }
}