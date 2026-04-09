<?php

namespace Vietiso\Modules\Booking\Excels;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportSheetExport
{
    public function __construct(private array $payload) {
    }
    public function build()
    {
        $p = $this->payload;
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Dashboard');

        $row = 1;

        // ===== Title & Filters =====
        $sheet->setCellValue("A{$row}", 'Booking Export');
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->setCellValue("A{$row}", 'From');      $sheet->setCellValue("B{$row}", $p['from'] ?? ''); $row++;
        $sheet->setCellValue("A{$row}", 'To');        $sheet->setCellValue("B{$row}", $p['to'] ?? '');   $row++;
        $sheet->setCellValue("A{$row}", 'Place ID');  $sheet->setCellValue("B{$row}", $p['place_id'] ?? ''); $row++;
        $row++; // blank line

        // ===== Summary =====
        $summaryTitleRow = $row;
        $sheet->setCellValue("A{$row}", 'Summary');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $sheet->mergeCells("A{$row}:B{$row}");
        $row++;

        $sheet->setCellValue("A{$row}", 'total_payment');              $sheet->setCellValue("B{$row}", $p['total_payment'] ?? 0); $row++;
        $sheet->setCellValue("A{$row}", 'total_quantity_ticket_sold'); $sheet->setCellValue("B{$row}", $p['total_quantity_ticket_sold'] ?? 0); $row++;
        $sheet->setCellValue("A{$row}", 'total_customer');             $sheet->setCellValue("B{$row}", $p['total_customer'] ?? 0);

        // Viền mỏng cho bảng summary
        $sheet->getStyle("A{$summaryTitleRow}:C{$row}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);$row++;

        $row++;

        // ===== Payment by method =====
        $methodTitleRow = $row;
        $sheet->setCellValue("A{$row}", 'Payment by method');
        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true); $row++;

        $sheet->fromArray(['type','total_price','symbol'], null, "A{$row}"); // header
        $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);
        $row++;

        $startMethodData = $row;
        foreach (($p['payment_methods'] ?? []) as $r) {
            $sheet->fromArray([
                $r['type'] ?? '',
                (float)($r['total_price'] ?? 0),
                $r['symbol'] ?? ''
            ], null, "A{$row}");
            $row++;
        }
        $endMethodData = $row - 1;
        $row++;

        // ===== By counter =====
        $counterTitleRow = $row;
        $sheet->setCellValue("A{$row}", 'By counter');
        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true); $row++;

        $sheet->fromArray(['counter_id','counter_title','total_quantity','total_price'], null, "A{$row}");
        $sheet->getStyle("A{$row}:D{$row}")->getFont()->setBold(true);
        $row++;

        $startCounterData = $row;
        foreach (($p['by_counter'] ?? []) as $r) {
            $sheet->fromArray([
                $r['counter_id'] ?? '',
                $r['counter_title'] ?? '',
                (string)($r['total_quantity'] ?? '0'),
                (float)($r['total_price'] ?? 0),
            ], null, "A{$row}");
            $row++;
        }
        $endCounterData = $row - 1;
        $row++;

        // ===== Ticket series =====
        $seriesTitleRow = $row;
        $sheet->setCellValue("A{$row}", 'Ticket series');
        $sheet->mergeCells("A{$row}:B{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true); $row++;

        $sheet->fromArray(['period','value'], null, "A{$row}");
        $sheet->getStyle("A{$row}:B{$row}")->getFont()->setBold(true);
        $row++;

        $startSeriesData = $row;
        foreach (($p['ticket_series'] ?? []) as $period => $value) {
            $sheet->fromArray([$period, (int)$value], null, "A{$row}");
            $row++;
        }
        $endSeriesData = $row - 1;

        // ===== Styles & Formatting =====
        $this->autoSizeAllColumns($sheet);
        // Freeze pane sau phần filter
        $sheet->freezePane('A6');

        // Viền mỏng cho các bảng có dữ liệu
        if ($methodTitleRow <= $endMethodData) {
            $sheet->getStyle("A{$methodTitleRow}:C{$endMethodData}")
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }
        if ($counterTitleRow <= $endCounterData) {
            $sheet->getStyle("A{$counterTitleRow}:D{$endCounterData}")
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }
        if ($seriesTitleRow <= $endSeriesData) {
            $sheet->getStyle("A{$seriesTitleRow}:B{$endSeriesData}")
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        $sheet->getStyle("B2:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT); // giữ text filter trái
        // Payment methods: total_price cột B của block đó là cột B? -> trong bảng methods là cột B (A: title, B: total_price, C: symbol)
        if ($startMethodData <= $endMethodData) {
            $sheet->getStyle("B{$startMethodData}:B{$endMethodData}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("B{$startMethodData}:B{$endMethodData}")
                ->getNumberFormat()->setFormatCode('#,##0');
        }
        // By counter: total_price là cột D
        if ($startCounterData <= $endCounterData) {
            $sheet->getStyle("D{$startCounterData}:D{$endCounterData}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("D{$startCounterData}:D{$endCounterData}")
                ->getNumberFormat()->setFormatCode('#,##0');
        }
        // Summary values (cột B)
        $summaryStart = $summaryTitleRow + 1;
        $summaryEnd   = $summaryStart + 2;
        $sheet->getStyle("B{$summaryStart}:B{$summaryEnd}")
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("B{$summaryStart}:B{$summaryEnd}")
            ->getNumberFormat()->setFormatCode('#,##0');

        return $spreadsheet;

    }

    private function autoSizeAllColumns(Worksheet $sheet): void
    {
        foreach ($sheet->getColumnIterator('A', $sheet->getHighestColumn()) as $column) {
            $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
        }
    }
}