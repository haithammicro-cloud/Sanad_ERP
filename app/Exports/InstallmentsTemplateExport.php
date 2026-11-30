<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InstallmentsTemplateExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return [
            'الرقم القومي',
            'الاسم',
            'كود الموظف',
            'قيمة القسط',
        ];
    }

    public function array(): array
    {
        return [
            ['28707200100486', 'ولاء مصطفى محمد علي', '4963', '1302.00'],
            ['28905150101234', 'أحمد بدوي عباس طاحون', '4977', '1070.00'],
        ];
    }

    // إضافة ?array لحل الخطأ وتوافق الدالة مع PHP 8 وإصدار المكتبة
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
