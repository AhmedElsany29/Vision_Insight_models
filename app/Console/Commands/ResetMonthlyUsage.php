<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\MonthlyUsage;
use Carbon\Carbon;

class ResetMonthlyUsage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'usage:reset-monthly';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset monthly usage statistics for all users';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting monthly usage reset...');

        $currentMonth = Carbon::now()->format('Y-m');
        
        // Get all users who don't have a record for the current month
        $usersWithoutCurrentMonth = \App\Models\User::whereDoesntHave('monthlyUsages', function ($query) use ($currentMonth) {
            $query->where('month_year', $currentMonth);
        })->get();

        $count = 0;
        foreach ($usersWithoutCurrentMonth as $user) {
            MonthlyUsage::create([
                'user_id' => $user->id,
                'month_year' => $currentMonth,
                'storage_used' => 0,
                'files_uploaded' => 0,
                'ai_operations' => 0,
                'models_used' => 0
            ]);
            $count++;
        }

        $this->info("Created {$count} new monthly usage records for {$currentMonth}");
        $this->info('Monthly usage reset completed successfully!');
    }
} 