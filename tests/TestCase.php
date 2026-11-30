<?php

namespace Tests;

use App\Models\BylawVersion;
use App\Models\FundProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\FundConfigService;
use Database\Seeders\BylawVersionSeeder;
use Database\Seeders\FundProfileSeeder;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected bool $seedFundProfile = true;

    protected function setUpTraits()
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException(
                'SECURITY GUARD: Refusing to run test traits against non-in-memory database ('
                . config('database.default') . ' / '
                . config('database.connections.' . config('database.default') . '.database') . ')!'
            );
        }

        return parent::setUpTraits();
    }

    protected function setUp(): void
    {
        parent::setUp();

        FundConfigService::clearCache();

        if ($this->seedFundProfile && Schema::hasTable('fund_profiles') && FundProfile::count() === 0) {
            (new FundProfileSeeder)->run();
        }

        if (Schema::hasTable('bylaw_versions') && BylawVersion::count() === 0) {
            (new BylawVersionSeeder)->run();
        }

        if ($this->shouldAuthenticate()) {
            $user = User::factory()->create();
            $role = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام']);
            $user->roles()->syncWithoutDetaching([$role->id]);
            $this->actingAs($user);

            if (property_exists($this, 'user') && !isset($this->user)) {
                $this->user = $user;
            }
        }
    }

    protected function createSuperAdmin(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $role = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام']);
        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user;
    }

    protected function shouldAuthenticate(): bool
    {
        return true;
    }
}
