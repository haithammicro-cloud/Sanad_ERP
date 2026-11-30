<?php

namespace App\Reports\Export;

use App\Models\ReportRun;
use App\Reports\Contracts\ReportDefinition;
use App\Reports\Support\ColumnDef;
use App\Services\Reports\ReportBrand;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * فئة تصدير جداول Excel المعتمدة بتوجيه RTL وتجميد رأس الجدول وتنسيق الأرقام
 */
class ReportExcelExport implements FromCollection, WithHeadings, WithStyles, WithEvents, WithColumnFormatting, ShouldAutoSize, WithTitle
{
    protected int $rowCount = 0;
    protected array $columns = [];

    public function __construct(
        protected ReportDefinition $report,
        protected array $filters = [],
        protected ?ReportRun $run = null
    ) {
        $this->columns = $this->report->columns();
    }

    public function title(): string
    {
        return mb_substr($this->report->title(), 0, 31);
    }

    public function headings(): array
    {
        return array_map(fn (ColumnDef $col) => $col->label, $this->columns);
    }

    public function collection(): Collection
    {
        $data = collect();
        $rows = $this->report->rows($this->filters);

        foreach ($rows as $row) {
            $this->rowCount++;
            $mappedRow = [];
            foreach ($this->columns as $col) {
                $rawVal = $col->getValue($row);
                if (is_numeric($rawVal) && in_array($col->type, ['money', 'int', 'percent'])) {
                    $mappedRow[] = (float) $rawVal;
                } else {
                    $mappedRow[] = $col->formatValue($rawVal, $row);
                }
            }
            $data->push($mappedRow);
        }

        // إضافة صف الإجماليات في نهاية الجدول إن وُجدت
        $totals = $this->report->totals($this->filters);
        if (! empty($totals)) {
            $totalRow = [];
            foreach ($this->columns as $index => $col) {
                if (isset($totals[$col->key])) {
                    $totalRow[] = $totals[$col->key];
                } elseif ($index === 0) {
                    $totalRow[] = 'الإجمالي العام المعتمد';
                } else {
                    $totalRow[] = '-';
                }
            }
            $data->push($totalRow);
            $this->rowCount++;
        }

        return $data;
    }

    public function columnFormats(): array
    {
        $formats = [];

        foreach ($this->columns as $i => $col) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            if ($col->type === 'money') {
                $formats[$letter] = '#,##0.00';
            } elseif ($col->type === 'int') {
                $formats[$letter] = '#,##0';
            } elseif ($col->type === 'percent') {
                $formats[$letter] = '0.00%';
            }
        }

        return $formats;
    }

    public function styles(Worksheet $sheet): array
    {
        $brand = ReportBrand::current();
        $headerHex = ltrim($brand->headerBg, '#');
        $textHex = ltrim($brand->headerText, '#');

        return [
            1 => [
                'font' => [
                    'bold'  => true,
                    'color' => ['rgb' => $textHex],
                    'size'  => 11,
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $headerHex],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $colCount = max(1, count($this->columns));
                $lastColLetter = Coordinate::stringFromColumnIndex($colCount);

                // 1. تفعيل الاتجاه RTL
                $sheet->setRightToLeft(true);

                // 2. تجميد صف الرأس الأول
                $sheet->freezePane('A2');

                // 3. تفعيل الفلتر التلقائي
                $sheet->setAutoFilter("A1:{$lastColLetter}1");

                // 4. ضبط اتجاه الطباعة وفق orientaton التقرير
                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(
                    $this->report->orientation() === 'L'
                        ? PageSetup::ORIENTATION_LANDSCAPE
                        : PageSetup::ORIENTATION_PORTRAIT
                );
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);

                // 5. تمييز صف الإجماليات الأخير إن وُجد
                if ($this->rowCount > 0 && ! empty($this->report->totals($this->filters))) {
                    $totalRowNum = $this->rowCount + 1;
                    $sheet->getStyle("A{$totalRowNum}:{$lastColLetter}{$totalRowNum}")->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => [
                            'fillType'   => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'E2E8F0'],
                        ],
                        'borders' => [
                            'top'    => ['borderStyle' => Border::BORDER_DOUBLE],
                            'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
                        ],
                    ]);
                }
            },
        ];
    }
}
