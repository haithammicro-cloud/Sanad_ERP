<?php

namespace App\Jobs\Reports;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Reports\ReportQueryEngine;
use App\Services\Reports\ReportQuerySpec;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunHeavyReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * مهلة التنفيذ القصوى للمهمة (بالثواني)
     */
    public int $timeout = 600;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public array $specArray,
        public User $user
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ReportQueryEngine $engine): void
    {
        $spec = ReportQuerySpec::fromArray($this->specArray);
        $spec->perPage = 5000; // معالجة الدفعة الكبيرة

        // التنفيذ وتسجيل التدقيق
        $result = $engine->run($spec, $this->user);

        // توثيق انتهاء مهمة الطابور
        AuditLog::create([
            'user_id' => $this->user->id,
            'action' => 'reports.query.heavy_job.completed',
            'route_name' => 'jobs.reports.run_heavy',
            'method' => 'QUEUE',
            'response_status' => 200,
            'ip_address' => '127.0.0.1',
            'metadata' => [
                'total_rows' => $result['meta']['total'] ?? 0,
                'execution_time_ms' => $result['meta']['execution_time_ms'] ?? 0,
            ],
        ]);
    }
}
