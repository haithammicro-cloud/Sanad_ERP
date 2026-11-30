<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceBenchmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_measure_routes_performance(): void
    {
        $user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($user);

        $routes = [
            'dashboard' => '/dashboard',
            'members' => '/members',
            'loans' => '/loans',
            'salaries_batch' => '/salaries/batch-update',
            'wage_rules' => '/salaries/wage-rules',
            'claims' => '/benefits/claims',
            'settings' => '/settings',
        ];

        echo "\n=== PERFORMANCE BENCHMARK REPORT ===\n";
        foreach ($routes as $name => $uri) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $t0 = microtime(true);
            $response = $this->get($uri);
            $totalTime = round((microtime(true) - $t0) * 1000, 2);
            $queries = DB::getQueryLog();
            $dbTime = round(array_sum(array_column($queries, 'time')), 2);
            $queryCount = count($queries);
            $status = $response->status();

            echo sprintf("%-18s | Status: %d | Total: %8.2f ms | DB: %8.2f ms | Queries: %d\n", $name, $status, $totalTime, $dbTime, $queryCount);
        }
        echo "====================================\n";

        $this->assertTrue(true);
    }
}
