<?php

namespace App\Console\Commands;

use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Member;
use App\Models\Voucher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SanadRemediateMember581Command extends Command
{
    protected $signature = 'sanad:remediate-member-581 {--dry-run : Only inspect without applying changes}';

    protected $description = 'Remediate historical records, frozen snapshots, and claims for Member 581 per statutory decree 691/2026';

    public function handle(): int
    {
        $this->info('بدء فحص ومعالجة سجلات العضو 581 (بدر أحمد محمود إبراهيم)...');

        $member = Member::where('national_id', '26601022401493')
            ->orWhere('employee_id', '581')
            ->first();

        if (! $member) {
            $this->warn('لم يتم العثور على العضو 581 في قاعدة البيانات.');
            return 0;
        }

        $this->line("تم تحديد العضو: [{$member->id}] {$member->name} (الرقم القومي: {$member->national_id})");

        $claims = BenefitClaim::where('member_id', $member->id)->orderBy('id')->get();
        if ($claims->isEmpty()) {
            $this->info('لا توجد مطالبات مسجلة للعضو.');
            return 0;
        }

        $isDryRun = $this->option('dry-run');

        DB::transaction(function () use ($member, $claims, $isDryRun) {
            foreach ($claims as $claim) {
                if ($claim->claim_type === 'original' || $claim->historical_entry_mode) {
                    $this->info("معالجة المطالبة الأصلية #{$claim->id}...");

                    $snapshot = $claim->snapshot ?? [];
                    $data = $snapshot['data'] ?? [];
                    $result = $snapshot['result'] ?? [];
                    $postAmData = $snapshot['post_amendment_data'] ?? [];
                    $postAmResult = $snapshot['post_amendment_result'] ?? [];

                    // 1. أجر وتفاصيل قبل التعديل (قرار 15 لسنة 2026)
                    $data['basic_salary'] = 3234.55;
                    $data['salary_source'] = 'الأجر الوظيفي في 01-01-2025 (قرار 15 لسنة 2026)';
                    $data['salary_notes'] = 'الأجر المعتمد وقت خروج العضو بالمعاش في 02-01-2026';
                    $result['gross_benefit'] = 143128.84;
                    $result['base_benefit'] = 143128.84;
                    $result['net_benefit'] = 141089.76;
                    $result['total_deductions'] = 2039.08;

                    // 2. أجر وتفاصيل بعد قرار الرقابة المالية المعدل بأثر رجعي (قرار 691 لسنة 2026)
                    $postAmData['basic_salary'] = 3575.27;
                    $postAmData['salary_source'] = 'الأجر الوظيفي في 01-07-2024 + 3.5% (قرار 691 لسنة 2026)';
                    $postAmResult['gross_benefit'] = 158205.70;
                    $postAmResult['base_benefit'] = 158205.70;
                    $postAmResult['net_benefit'] = 156166.62;
                    $postAmResult['total_deductions'] = 2039.08;

                    // 3. المطابقة المالية الدقيقة
                    $reconciliation = [
                        'status' => 'underpaid',
                        'historical_disbursed' => 141512.00,
                        'baseline_net' => 141089.76,
                        'initial_baseline_net' => 141089.76,
                        'initial_variance' => -422.24,
                        'new_entitlement' => 156166.62,
                        'difference_amount' => 14654.62,
                        'total_paid' => 141512.00,
                    ];

                    $snapshot['data'] = $data;
                    $snapshot['result'] = $result;
                    $snapshot['post_amendment_data'] = $postAmData;
                    $snapshot['post_amendment_result'] = $postAmResult;
                    $snapshot['reconciliation'] = $reconciliation;
                    $snapshot['original_baseline_net'] = 141089.76;
                    $snapshot['new_entitlement'] = 156166.62;
                    $snapshot['difference_amount'] = 14654.62;
                    $snapshot['historical_disbursed'] = 141512.00;

                    if (! $isDryRun) {
                        $claim->update([
                            'original_disbursed_amount' => 141512.00,
                            'retroactive_difference_amount' => 14654.62,
                            'snapshot' => $snapshot,
                        ]);
                    }

                    $this->line("  تم تحديث اللقطة المالية المجمدة للمطالبة #{$claim->id} (المنصرف: 141,512.00 | الجديد: 156,166.62 | الفرق: 14,654.62)");
                } elseif ($claim->parent_claim_id || str_contains((string) $claim->case_type, 'adjustment') || $claim->claim_type === 'adjustment') {
                    $this->info("معالجة مطالبة الفروق التكميلية (BEN-ADJ-01) #{$claim->id}...");

                    $snapshot = $claim->snapshot ?? [];
                    $data = $snapshot['data'] ?? [];
                    $data['basic_salary'] = 3575.27;
                    $data['post_amendment_basic_salary'] = 3575.27;
                    $data['pre_amendment_basic_salary'] = 3234.55;

                    $snapshot['data'] = $data;
                    $snapshot['new_calculated_amount'] = 156166.62;
                    $snapshot['original_paid_amount'] = 141512.00;
                    $snapshot['difference_due'] = 14654.62;
                    $snapshot['total_adjustment_difference'] = 14654.62;

                    if (! $isDryRun) {
                        $claim->update([
                            'historical_entry_mode' => false,
                            'calculated_amount' => 14654.62,
                            'snapshot' => $snapshot,
                        ]);
                    }

                    $this->line("  تم تحديث مطالبة الفروق #{$claim->id} (قيمة المطالبة الصافية: 14,654.62 ج.م)");
                }
            }
        });

        $this->info('اكتملت معالجة ومطابقة سجلات العضو 581 بنجاح.');
        return 0;
    }
}
