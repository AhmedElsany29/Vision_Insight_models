<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AiModel;
use Illuminate\Support\Facades\Log;

class CheckModelStatus extends Command
{
    protected $signature = 'models:status';
    protected $description = 'Check status of all AI models and their Docker images';

    public function handle()
    {
        $this->info('🔍 Checking AI Model Status...');
        $this->newLine();

        $models = AiModel::orderBy('created_at', 'desc')->get();

        if ($models->isEmpty()) {
            $this->warn('No AI models found.');
            return 0;
        }

        $headers = ['ID', 'Name', 'Status', 'Docker Image', 'PID', 'Port'];
        $rows = [];

        foreach ($models as $model) {
            $dockerImage = $model->docker_image ?: 'N/A';
            $pid = $model->pid ?: 'N/A';

            $statusColor = $this->getStatusColor($model->status);
            $status = "<fg={$statusColor}>{$model->status}</>";

            $rows[] = [
                $model->id,
                $model->name,
                $status,
                $dockerImage,
                $pid,
                $model->port
            ];
        }

        $this->table($headers, $rows);

        // Summary
        $this->newLine();
        $this->info('📊 Summary:');
        $this->line("Total Models: {$models->count()}");
        $this->line("Ready: " . $models->where('status', 'ready')->count());
        $this->line("Building: " . $models->where('status', 'building')->count());
        $this->line("Failed: " . $models->where('status', 'failed')->count());
        $this->line("Running: " . $models->where('status', 'running')->count());

        return 0;
    }

    private function getStatusColor($status)
    {
        return match($status) {
            'ready' => 'green',
            'building' => 'blue',
            'failed' => 'red',
            'pending' => 'yellow',
            default => 'white'
        };
    }
} 