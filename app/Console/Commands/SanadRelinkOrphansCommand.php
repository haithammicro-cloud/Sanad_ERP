<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\BenefitClaim;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\MemberUnpaidLeave;
use App\Models\MonthlySubscription;
use App\Services\NationalIdService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SanadRelinkOrphansCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sanad:relink-orphans {--dry-run : تشغيل وضع المعاينة والتدقيق دون تعديل قاعدة البيانات}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'فحص واكتشاف السجلات المعزولة (Orphan Records) في الجداول التشغيلية وإعادة ربطها بالأعضاء آلياً';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');

        $this->info('🔍 فحص وتدقيق السجلات المعزولة وإعادة الربط الذكي (قرار 548 لسنة 1994)');
        $this->line('   التاريخ: ' . now()->toDateTimeString() . ($isDryRun ? ' [وضع المعاينة الفاحصة - بدون تعديل]' : ''));
        $this->newLine();

        $tables = [
            [
                'name' => 'الإجازات بدون مرتب (member_unpaid_leaves)',
                'table' => 'member_unpaid_leaves',
                'model' => MemberUnpaidLeave::class,
                'foreign_key' => 'member_id',
            ],
            [
                'name' => 'القروض والسلف (loans)',
                'table' => 'loans',
                'model' => Loan::class,
                'foreign_key' => 'member_id',
            ],
            [
                'name' => 'الاشتراكات الشهرية (monthly_subscriptions)',
                'table' => 'monthly_subscriptions',
                'model' => MonthlySubscription::class,
                'foreign_key' => 'member_id',
            ],
            [
                'name' => 'سجلات الأجور (member_salaries)',
                'table' => 'member_salaries',
                'model' => MemberSalary::class,
                'foreign_key' => 'member_id',
            ],
            [
                'name' => 'مطالبات المزايا (benefit_claims)',
                'table' => 'benefit_claims',
                'model' => BenefitClaim::class,
                'foreign_key' => 'member_id',
            ],
        ];

        $summary = [];
        $totalOrphansFound = 0;
        $totalRepaired = 0;

        foreach ($tables as $t) {
            $tableName = $t['table'];
            $totalCount = DB::table($tableName)->count();

            // العثور على السجلات التي تشير إلى معرف عضو غير موجود في جدول الأعضاء
            $orphans = DB::table($tableName)
                ->whereNotExists(function ($q) use ($tableName) {
                    $q->select(DB::raw(1))
                        ->from('members')
                        ->whereColumn('members.id', "{$tableName}.member_id");
                })
                ->get();

            $orphanCount = $orphans->count();
            $repairedThisTable = 0;

            if ($orphanCount > 0) {
                $totalOrphansFound += $orphanCount;

                foreach ($orphans as $orphan) {
                    $matchedMember = $this->attemptMatchMember($tableName, $orphan);

                    if ($matchedMember) {
                        if (!$isDryRun) {
                            DB::table($tableName)
                                ->where('id', $orphan->id)
                                ->update(['member_id' => $matchedMember->id]);

                            AuditLog::create([
                                'user_id' => 1,
                                'action' => 'data_repair.relink_orphan',
                                'model_type' => $t['model'],
                                'model_id' => $orphan->id,
                                'description' => "إعادة ربط سجل معزول برقم ({$orphan->id}) في جدول ({$tableName}) بالعضو [{$matchedMember->name}] - رقم قومي: {$matchedMember->national_id}.",
                                'ip_address' => '127.0.0.1',
                            ]);
                        }
                        $repairedThisTable++;
                        $totalRepaired++;
                    }
                }
            }

            $validCount = $totalCount - $orphanCount;

            $summary[] = [
                'table' => $t['name'],
                'total' => number_format($totalCount),
                'valid' => number_format($validCount),
                'orphans' => $orphanCount > 0 ? "<fg=red>{$orphanCount}</>" : "<fg=green>0</>",
                'repaired' => $repairedThisTable > 0 ? "<fg=green>{$repairedThisTable}</>" : '0',
            ];
        }

        $this->table(
            ['الجدول التشغيلي', 'إجمالي السجلات', 'سجلات سليمة الارتباط', 'سجلات معزولة', 'تم تصحيحها'],
            $summary
        );

        $this->newLine();

        if ($totalOrphansFound === 0) {
            $this->info('✅ كافة السجلات التشغيلية في قاعدة البيانات سليمة 100% ومقترنة بأعضاء مسجلين ومعتمدين.');
            return Command::SUCCESS;
        }

        if ($isDryRun) {
            $this->warn("⚠️ تم رصد ({$totalOrphansFound}) سجلاً معزولاً. لإعادة ربط ما يمكن التعرف عليه، قم بتشغيل الأمر بدون خيار --dry-run.");
        } else {
            $this->info("✨ تم فحص السجلات المعزولة بنجاح: تم إعادة ربط وتصحيح ({$totalRepaired}) من أصل ({$totalOrphansFound}) سجلاً.");
        }

        return Command::SUCCESS;
    }

    /**
     * محاولة التعرف على العضو صاحب السجل المعزول عبر الأرقام القومية أو الأكواد المذكورة في حقول السجل
     */
    protected function attemptMatchMember(string $table, object $record): ?Member
    {
        // 1. فحص وجود رقم قومي في الملاحظات أو القرارات أو الحقول النصية
        $searchTexts = [];
        if (isset($record->notes)) $searchTexts[] = $record->notes;
        if (isset($record->decision_number)) $searchTexts[] = $record->decision_number;
        if (isset($record->request_number)) $searchTexts[] = $record->request_number;
        if (isset($record->check_number)) $searchTexts[] = $record->check_number;

        foreach ($searchTexts as $txt) {
            if (empty($txt)) continue;

            // البحث عن نمط 14 رقماً
            if (preg_match('/\b(2|3)\d{13}\b/', (string) $txt, $matches)) {
                $cleanNid = NationalIdService::normalize($matches[0]);
                $member = Member::where('national_id', $cleanNid)->first();
                if ($member) {
                    return $member;
                }
            }
        }

        return null;
    }
}
