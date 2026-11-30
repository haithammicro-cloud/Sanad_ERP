<?php

namespace App\Imports;

use App\Models\BankStatementLine;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class BankStatementImport implements ToModel, WithHeadingRow
{
    protected $statementId;

    protected $bankId;

    public function __construct($statementId, $bankId)
    {
        $this->statementId = $statementId;
        $this->bankId = $bankId;
    }

    public function model(array $row): Model|array|null
    {
        $date = $row['tarykh_alhrk'] ?? $row['تاريخ_الحركة'] ?? $row['date'] ?? null;
        if (! $date) {
            return null;
        }

        try {
            // معالجة تواريخ إكسيل الرقمية أو النصية
            $txDate = is_numeric($date)
                ? Date::excelToDateTimeObject($date)->format('Y-m-d')
                : Carbon::parse($date)->format('Y-m-d');
        } catch (\Exception $e) {
            $txDate = now()->format('Y-m-d');
        }

        $desc = $row['albyan'] ?? $row['البيان'] ?? $row['description'] ?? 'حركة بنكية';
        $ref = $row['rkm_alshyk_almrja'] ?? $row['رقم_الشيك_المرجع'] ?? $row['reference'] ?? null;

        if (! $ref) {
            foreach ($row as $k => $v) {
                $kStr = (string) $k;
                if (str_contains($kStr, 'shyk') || str_contains($kStr, 'mrja') || str_contains($kStr, 'ref') || str_contains($kStr, 'شيك') || str_contains($kStr, 'مرجع')) {
                    $ref = $v;
                    break;
                }
            }
        }

        $withdrawal = (float) ($row['shb_mdyn'] ?? $row['سحب_مدين'] ?? $row['withdrawal'] ?? 0);
        $deposit = (float) ($row['aydaa_dayn'] ?? $row['إيداع_دائن'] ?? $row['deposit'] ?? 0);
        $balance = (float) ($row['alrsyd_bad_alhrk'] ?? $row['الرصيد_بعد_الحركة'] ?? $row['balance'] ?? 0);

        return new BankStatementLine([
            'bank_statement_id' => $this->statementId,
            'bank_id' => $this->bankId,
            'transaction_date' => $txDate,
            'description' => $desc,
            'reference_number' => $ref,
            'withdrawal' => $withdrawal,
            'deposit' => $deposit,
            'balance' => $balance,
            'is_reconciled' => false,
        ]);
    }
}
