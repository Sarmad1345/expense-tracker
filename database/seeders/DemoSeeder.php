<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Local demo data. Run: php artisan db:seed --class=DemoSeeder
 * Login: demo@example.test / password
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::where('email', 'demo@example.test')->delete();

        $user = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@example.test',
            'password' => 'password',
        ]);

        $cat = $user->categories()->pluck('id', 'name');
        $today = Carbon::today();
        $month = $today->copy()->startOfMonth();

        $user->budgets()->create(['year' => $month->year, 'month' => $month->month, 'amount' => 50000]);
        $prev = $month->copy()->subMonth();
        $user->budgets()->create(['year' => $prev->year, 'month' => $prev->month, 'amount' => 45000]);

        $user->incomes()->create(['amount' => 10000, 'date' => $month->toDateString(), 'source' => 'Freelance', 'note' => 'Client payment']);

        $rows = [
            [0, 'Grocery', 3200, 'Doodh, anday, bread', 'cash'],
            [0, 'Petrol', 2500, 'Bike petrol', 'cash'],
            [-1, 'Food', 1200, 'Lunch with friends', 'jazzcash'],
            [-1, 'Bills', 6000, 'Bijli ka bill', 'easypaisa'],
            [-2, 'Medicine', 850, 'Dawai', 'cash'],
            [-3, 'Shopping', 4500, 'Shoes', 'card'],
        ];
        foreach ($rows as [$offset, $name, $amount, $note, $method]) {
            $date = $today->copy()->addDays($offset);
            if ($date->lt($month)) {
                continue;
            }
            $user->expenses()->create([
                'category_id' => $cat[$name], 'amount' => $amount, 'date' => $date->toDateString(),
                'note' => $note, 'payment_method' => $method,
            ]);
        }

        // Last month, for the reports comparison.
        $user->expenses()->create(['category_id' => $cat['Grocery'], 'amount' => 9000, 'date' => $prev->copy()->addDays(5)->toDateString(), 'note' => 'Monthly grocery', 'payment_method' => 'cash']);
        $user->expenses()->create(['category_id' => $cat['Petrol'], 'amount' => 7000, 'date' => $prev->copy()->addDays(10)->toDateString(), 'note' => 'Petrol', 'payment_method' => 'cash']);

        $user->categories()->where('name', 'Grocery')->update(['monthly_limit' => 15000]);
        $user->categories()->where('name', 'Shopping')->update(['monthly_limit' => 5000]);

        $user->plannedItems()->create(['title' => 'Internet bill', 'estimated_amount' => 2500, 'due_date' => $today->copy()->addDays(3)->toDateString(), 'category_id' => $cat['Bills']]);
        $user->plannedItems()->create(['title' => 'Ammi ki dawai', 'estimated_amount' => 1800, 'due_date' => $today->copy()->addDays(7)->toDateString(), 'category_id' => $cat['Medicine']]);

        $user->recurringExpenses()->create(['title' => 'House rent', 'amount' => 15000, 'day_of_month' => 1, 'category_id' => $cat['Bills'], 'payment_method' => 'bank']);
    }
}
