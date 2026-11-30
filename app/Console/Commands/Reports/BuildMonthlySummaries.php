<?php

namespace App\Console\Commands\Reports;

use App\Models\Loan;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\ReportSummaryMonthly;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BuildMonthlySummaries extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:build-monthly-summaries
                            {--period= : الفترة المحددة بصيغة YYYY-MM (افتراضياً الشهر السابق)}
                            {--all : إعادة بناء كافة الملخصات التاريخية}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'بناء وتحديث جدول الملخص الشهري التجميعي للتقارير التاريخية (REPX-04)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('بدء بناء الملخصات الشهرية التجميعية للتقارير التاريخية...');

        $periods = [];

        if ($this->option('all')) {
            // جلب كافة الفترات المتوفرة في الاشتراكات الشهرية
            $distinctPeriods = MonthlySubscription::select('year', 'month')
                ->distinct()
                ->orderBy('year')
                ->orderBy('month')
                ->get();

            foreach ($distinctPeriods as $dp) {
                if ($dp->year && $dp->month) {
                    $periods[] = sprintf('%04d-%02d', $dp->year, $dp->month);
                }
            }
        } elseif ($this->option('period')) {
            $periods[] = trim($this->option('period'));
        } else {
            // الشهر الحالي أو السابق
            $periods[] = Carbon::now()->subMonth()->format('Y-m');
        }

        if (empty($periods)) {
            $periods[] = Carbon::now()->format('Y-m');
        }

        $this->info(sprintf('الفترات المستهدفة للمعالجة: %d فترة.', count($periods)));

        $now = Carbon::now();

        foreach ($periods as $period) {
            $this->line("معالجة الفترة: {$period}...");
            [$year, $month] = explode('-', $period);
            $year = (int) $year;
            $month = (int) $month;

            // استرجاع كافة الأعضاء
            Member::chunk(200, function ($members) use ($period, $year, $month, $now) {
                foreach ($members as $member) {
                    // اشتراكات الشهر
                    $subs = MonthlySubscription::where('member_id', $member->id)
                        ->where('year', $year)
                        ->where('month', $month)
                        ->get();

                    $due = (float) $subs->sum('subscription_amount');
                    $paid = (float) $subs->where('is_paid', true)->sum('subscription_amount');

                    // رصيد القروض القائم حتى هذه الفترة
                    $loanBalance = (float) Loan::where('member_id', $member->id)
                        ->where('status', 'active')
                        ->sum('total_amount_with_interest');

                    ReportSummaryMonthly::updateOrCreate(
                        [
                            'member_id' => $member->id,
                            'period' => $period,
                        ],
                        [
                            'subscriptions_due' => $due,
                            'subscriptions_paid' => $paid,
                            'loan_balance' => $loanBalance,
                            'account_balances' => [
                                'member_id' => $member->id,
                                'calculated_period' => $period,
                            ],
                            'generated_at' => $now,
                        ]
                    );
                }
            });
        }

        $this->info('تم إنجاز بناء الملخصات الشهرية التجميعية بنجاح.');

        return self::SUCCESS;
    }
}
