<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\ProcessVisionAiJob;
use Illuminate\Support\Facades\Log;

class TestQueue extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue:test-vision-ai {--user-id=1} {--model-id=1}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Vision AI queue by dispatching a test job';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userId = $this->option('user-id');
        $modelId = $this->option('model-id');

        $this->info("Testing Vision AI queue...");
        $this->info("User ID: {$userId}");
        $this->info("Model ID: {$modelId}");

        try {
            // Dispatch a test job
            ProcessVisionAiJob::dispatch($userId, $modelId, [
                'file_ids' => [],
                'folder_ids' => [],
                'tags' => []
            ]);

            $this->info("✅ Test job dispatched successfully!");
            $this->info("Check the queue worker to see if it processes the job.");
            
            return 0;
        } catch (\Exception $e) {
            $this->error("❌ Failed to dispatch test job: " . $e->getMessage());
            Log::error("Queue test failed: " . $e->getMessage());
            return 1;
        }
    }
}
