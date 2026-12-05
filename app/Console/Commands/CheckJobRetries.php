<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Job;

class CheckJobRetries extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jobs:check-retries {--job-id=} {--user-id=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check job retry status and limits';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $jobId = $this->option('job-id');
        $userId = $this->option('user-id');

        if ($jobId) {
            $this->checkSpecificJob($jobId);
        } elseif ($userId) {
            $this->checkUserJobs($userId);
        } else {
            $this->checkAllFailedJobs();
        }

        return 0;
    }

    private function checkSpecificJob($jobId)
    {
        $job = Job::find($jobId);
        
        if (!$job) {
            $this->error("❌ Job with ID {$jobId} not found");
            return;
        }

        $this->displayJobInfo($job);
    }

    private function checkUserJobs($userId)
    {
        $jobs = Job::where('user_id', $userId)
            ->where('status', 'failed')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($jobs->isEmpty()) {
            $this->info("✅ No failed jobs found for user {$userId}");
            return;
        }

        $this->info("📋 Failed jobs for user {$userId}:");
        $this->newLine();

        foreach ($jobs as $job) {
            $this->displayJobInfo($job);
            $this->newLine();
        }
    }

    private function checkAllFailedJobs()
    {
        $jobs = Job::where('status', 'failed')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($jobs->isEmpty()) {
            $this->info("✅ No failed jobs found");
            return;
        }

        $this->info("📋 All failed jobs:");
        $this->newLine();

        foreach ($jobs as $job) {
            $this->displayJobInfo($job);
            $this->newLine();
        }
    }

    private function displayJobInfo($job)
    {
        $status = $job->canRetry() ? '🔄 Can Retry' : '❌ Max Retries Reached';
        $retryInfo = $job->retry_count . '/' . 3 . ' retries used';
        
        $this->line("Job ID: {$job->id}");
        $this->line("Status: {$status}");
        $this->line("Retry Count: {$retryInfo}");
        $this->line("Remaining Retries: {$job->getRemainingRetries()}");
        $this->line("Created: {$job->created_at}");
        
        if ($job->last_retry_at) {
            $this->line("Last Retry: {$job->last_retry_at}");
        }
        
        if (isset($job->output['error'])) {
            $this->line("Error: {$job->output['error']}");
        }
        
        $this->line("User ID: {$job->user_id}");
        $this->line("Model ID: {$job->model_id}");
    }
} 