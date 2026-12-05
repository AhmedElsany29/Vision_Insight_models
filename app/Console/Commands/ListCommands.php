<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ListCommands extends Command
{
    protected $signature = 'ai:help';
    protected $description = 'List all AI model and Docker-related commands';

    public function handle()
    {
        $this->info('🤖 AI Model Management Commands');
        $this->newLine();

        $commands = [
            [
                'Command' => 'docker:build {modelId}',
                'Description' => 'Build Docker image for a specific model',
                'Example' => 'php artisan docker:build 1'
            ],
            [
                'Command' => 'models:status',
                'Description' => 'Check status of all AI models and their Docker images',
                'Example' => 'php artisan models:status'
            ],
            [
                'Command' => 'docker:info',
                'Description' => 'Check Docker connectivity and system information',
                'Example' => 'php artisan docker:info'
            ],
            [
                'Command' => 'docker:cleanup [--force]',
                'Description' => 'Clean up failed Docker builds, orphaned images, and AI model resources',
                'Example' => 'php artisan docker:cleanup --force'
            ],
            [
                'Command' => 'docker:cleanup {modelId}',
                'Description' => 'Clean up Docker resources for a specific model (even if deleted)',
                'Example' => 'php artisan docker:cleanup 5'
            ],
            [
                'Command' => 'docker:cleanup --test',
                'Description' => 'Test Docker cleanup functionality',
                'Example' => 'php artisan docker:cleanup --test'
            ],
            [
                'Command' => 'ai:help',
                'Description' => 'Show this help message',
                'Example' => 'php artisan ai:help'
            ]
        ];

        $this->table(['Command', 'Description', 'Example'], $commands);

        $this->newLine();
        $this->info('📋 Quick Reference:');
        $this->line('• Use <fg=yellow>models:status</> to check all model statuses');
        $this->line('• Use <fg=yellow>docker:info</> to troubleshoot Docker issues');
        $this->line('• Use <fg=yellow>docker:cleanup</> to free up disk space');
        $this->line('• Use <fg=yellow>docker:cleanup {id}</> to clean up a specific model');
        $this->line('• Use <fg=yellow>docker:build {id}</> to rebuild a specific model');

        $this->newLine();
        $this->info('🔧 Model Status Values:');
        $this->line('• <fg=yellow>pending</> - Model uploaded, waiting for build');
        $this->line('• <fg=blue>building</> - Docker image is being built');
        $this->line('• <fg=green>ready</> - Model is ready to use');
        $this->line('• <fg=red>failed</> - Build failed, needs attention');

        return 0;
    }
} 