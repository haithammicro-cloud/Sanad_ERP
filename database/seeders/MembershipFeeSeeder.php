<?php

namespace Database\Seeders;

use App\Models\MembershipFee;
use Illuminate\Database\Seeder;

class MembershipFeeSeeder extends Seeder
{
    public function run()
    {
        $fees = [
            ['age' => 21, 'remaining_years' => 39, 'multiplier_months' => 0.00],
            ['age' => 22, 'remaining_years' => 38, 'multiplier_months' => 0.02],
            ['age' => 23, 'remaining_years' => 37, 'multiplier_months' => 0.25],
            ['age' => 24, 'remaining_years' => 36, 'multiplier_months' => 0.48],
            ['age' => 25, 'remaining_years' => 35, 'multiplier_months' => 0.71],
            ['age' => 26, 'remaining_years' => 34, 'multiplier_months' => 0.94],
            ['age' => 27, 'remaining_years' => 33, 'multiplier_months' => 1.16],
            ['age' => 28, 'remaining_years' => 32, 'multiplier_months' => 1.38],
            ['age' => 29, 'remaining_years' => 31, 'multiplier_months' => 1.59],
            ['age' => 30, 'remaining_years' => 30, 'multiplier_months' => 1.79],
            ['age' => 31, 'remaining_years' => 29, 'multiplier_months' => 1.98],
            ['age' => 32, 'remaining_years' => 28, 'multiplier_months' => 2.16],
            ['age' => 33, 'remaining_years' => 27, 'multiplier_months' => 2.32],
            ['age' => 34, 'remaining_years' => 26, 'multiplier_months' => 2.46],
            ['age' => 35, 'remaining_years' => 25, 'multiplier_months' => 2.58],
            ['age' => 36, 'remaining_years' => 24, 'multiplier_months' => 2.81],
            ['age' => 37, 'remaining_years' => 23, 'multiplier_months' => 3.01],
            ['age' => 38, 'remaining_years' => 22, 'multiplier_months' => 3.19],
            ['age' => 39, 'remaining_years' => 21, 'multiplier_months' => 3.35],
            ['age' => 40, 'remaining_years' => 20, 'multiplier_months' => 3.48],
            ['age' => 41, 'remaining_years' => 19, 'multiplier_months' => 3.61],
            ['age' => 42, 'remaining_years' => 18, 'multiplier_months' => 3.69],
            ['age' => 43, 'remaining_years' => 17, 'multiplier_months' => 3.77],
            ['age' => 44, 'remaining_years' => 16, 'multiplier_months' => 3.70],
            ['age' => 45, 'remaining_years' => 15, 'multiplier_months' => 3.75],
            ['age' => 46, 'remaining_years' => 14, 'multiplier_months' => 3.65],
            ['age' => 47, 'remaining_years' => 13, 'multiplier_months' => 3.65],
            ['age' => 48, 'remaining_years' => 12, 'multiplier_months' => 3.51],
            ['age' => 49, 'remaining_years' => 11, 'multiplier_months' => 3.46],
            ['age' => 50, 'remaining_years' => 10, 'multiplier_months' => 3.27],
            ['age' => 51, 'remaining_years' => 9, 'multiplier_months' => 3.18],
            ['age' => 52, 'remaining_years' => 8, 'multiplier_months' => 3.04],
            ['age' => 53, 'remaining_years' => 7, 'multiplier_months' => 2.86],
            ['age' => 54, 'remaining_years' => 6, 'multiplier_months' => 2.64],
            ['age' => 55, 'remaining_years' => 5, 'multiplier_months' => 2.36],
            ['age' => 56, 'remaining_years' => 4, 'multiplier_months' => 2.02],
            ['age' => 57, 'remaining_years' => 3, 'multiplier_months' => 1.62],
            ['age' => 58, 'remaining_years' => 2, 'multiplier_months' => 1.15],
            ['age' => 59, 'remaining_years' => 1, 'multiplier_months' => 0.62],
            ['age' => 60, 'remaining_years' => 0, 'multiplier_months' => 0.00],
        ];

        foreach ($fees as $fee) {
            MembershipFee::updateOrCreate(
                ['age' => $fee['age']],
                $fee
            );
        }
    }
}
