<?php

namespace Database\Seeders;

use App\Models\Application;
use Illuminate\Database\Seeder;

class ApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $faker = fake();

        for ($i = 0; $i < 40; $i++) {
            $employmentType = $faker->randomElement(['salaried', 'self-employed']);
            $monthlyIncome = $faker->numberBetween(15000, 120000);
            $loanAmount = $faker->numberBetween(10000, 150000);

            $riskReasons = [];
            if ($loanAmount > 50000 && $monthlyIncome < 25000) {
                $riskReasons[] = 'Loan amount exceeds 50,000 while monthly income is below 25,000.';
            }
            if ($employmentType === 'self-employed') {
                $riskReasons[] = 'Applicant is self-employed.';
            }

            Application::create([
                'first_name' => $faker->firstName(),
                'last_name' => $faker->lastName(),
                'email' => $faker->unique()->safeEmail(),
                'phone' => $faker->numerify('03#########'),
                'loan_amount' => $loanAmount,
                'employment_type' => $employmentType,
                'monthly_income' => $monthlyIncome,
                'consent' => true,
                'risk_flag' => !empty($riskReasons),
                'notes' => empty($riskReasons) ? null : implode(' ', $riskReasons),
                'created_at' => now()->subDays(rand(0, 30)),
                'updated_at' => now(),
            ]);
        }
    }
}
