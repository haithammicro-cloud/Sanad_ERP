<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NavigationBlueprintTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_routes_in_navigation_config_are_valid_and_registered(): void
    {
        $menu = config('navigation.menu', []);
        $this->assertNotEmpty($menu);

        foreach ($menu as $item) {
            if (isset($item['route'])) {
                $this->assertTrue(
                    Route::has($item['route']),
                    "الرابط الرئيسي [{$item['route']}] المعرف في config/navigation.php غير مسجل في routes/web.php"
                );
            }

            if (! empty($item['children'])) {
                foreach ($item['children'] as $child) {
                    if (isset($child['route'])) {
                        $this->assertTrue(
                            Route::has($child['route']),
                            "الرابط الفرعي [{$child['route']}] المعرف في config/navigation.php غير مسجل في routes/web.php"
                        );
                    }
                }
            }
        }
    }
}
