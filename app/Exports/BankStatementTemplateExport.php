<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BankStatementTemplateExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return [
            'تاريخ الحركة',
            'البيان',
            'رقم الشيك / المرجع',
            'سحب (مدين)',
            'إيداع (دائن)',
            'الرصيد بعد الحركة',
        ];
    }

    public function array(): array
    {
        return [
            ['2026-09-01', 'رصيد افتتاحي منقول', '', '0.00', '0.00', '150000.00'],
            ['2026-09-05', 'صرف شيك قرض عضو', '100452', '25000.00', '0.00', '125000.00'],
            ['2026-09-10', 'إيداع نقدي تحصيل اشتراكات', 'DEP-891', '0.00', '45000.00', '170000.00'],
            ['2026-09-15', 'عمولات ومصاريف بنكية', '', '150.00', '0.00', '169850.00'],
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $sheet->setRightToLeft(true);

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1A4331'],
                ],
            ],
        ];
    }
}
