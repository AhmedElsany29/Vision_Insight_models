<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AiModel;
use Illuminate\Support\Facades\File;

class WatchdogStuckBuilds extends Command
{
    protected $signature = 'models:watchdog';
    protected $description = 'Mark stuck Docker builds as failed';

    public function handle()
    {
        $timeoutMinutes = 35; // Slightly longer than your job timeout
        $stuckModels = AiModel::where('status', 'building')
            ->where('updated_at', '<', now()->subMinutes($timeoutMinutes))
            ->get();

        foreach ($stuckModels as $model) {
            $model->update(['status' => 'failed']);
            File::append(storage_path("logs/docker_build_{$model->id}.log"), "[".now()."] Build marked as failed by watchdog\n");
            $this->info("Model {$model->id} marked as failed.");
        }
    }
} 