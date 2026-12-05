<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class DockerInfo extends Command
{
    protected $signature = 'docker:info';
    protected $description = 'Check Docker connectivity and system information';

    public function handle()
    {
        $this->info('🐳 Docker System Information');
        $this->newLine();

        // Check if Docker is installed and running
        $this->info('🔍 Checking Docker installation...');
        $dockerVersion = shell_exec('docker --version 2>&1');
        
        if (strpos($dockerVersion, 'Docker version') !== false) {
            $this->info("✅ Docker installed: " . trim($dockerVersion));
        } else {
            $this->error("❌ Docker not found or not accessible");
            $this->line("Please ensure Docker is installed and running.");
            return 1;
        }

        // Check Docker daemon status
        $this->newLine();
        $this->info('🔍 Checking Docker daemon...');
        $dockerInfo = shell_exec('docker info 2>&1');
        
        if (strpos($dockerInfo, 'Server Version') !== false) {
            $this->info('✅ Docker daemon is running');
            
            // Extract useful information
            $lines = explode("\n", $dockerInfo);
            $info = [];
            
            foreach ($lines as $line) {
                if (strpos($line, 'Server Version:') !== false) {
                    $info['version'] = trim(str_replace('Server Version:', '', $line));
                }
                if (strpos($line, 'Operating System:') !== false) {
                    $info['os'] = trim(str_replace('Operating System:', '', $line));
                }
                if (strpos($line, 'Kernel Version:') !== false) {
                    $info['kernel'] = trim(str_replace('Kernel Version:', '', $line));
                }
                if (strpos($line, 'Total Memory:') !== false) {
                    $info['memory'] = trim(str_replace('Total Memory:', '', $line));
                }
            }
            
            if (isset($info['version'])) {
                $this->line("Server Version: {$info['version']}");
            }
            if (isset($info['os'])) {
                $this->line("Operating System: {$info['os']}");
            }
            if (isset($info['kernel'])) {
                $this->line("Kernel Version: {$info['kernel']}");
            }
            if (isset($info['memory'])) {
                $this->line("Total Memory: {$info['memory']}");
            }
        } else {
            $this->error('❌ Docker daemon is not running');
            $this->line("Please start Docker Desktop or the Docker service.");
            return 1;
        }

        // Check Docker images
        $this->newLine();
        $this->info('🔍 Checking Docker images...');
        $images = shell_exec('docker images --format "table {{.Repository}}\t{{.Tag}}\t{{.Size}}" 2>&1');
        
        if (strpos($images, 'REPOSITORY') !== false) {
            $this->info('✅ Docker images found:');
            $this->line($images);
        } else {
            $this->warn('⚠️  No Docker images found');
        }

        // Check Docker containers
        $this->newLine();
        $this->info('🔍 Checking Docker containers...');
        $containers = shell_exec('docker ps -a --format "table {{.Names}}\t{{.Image}}\t{{.Status}}" 2>&1');
        
        if (strpos($containers, 'NAMES') !== false) {
            $this->info('✅ Docker containers found:');
            $this->line($containers);
        } else {
            $this->warn('⚠️  No Docker containers found');
        }

        // Test Docker build capability
        $this->newLine();
        $this->info('🔍 Testing Docker build capability...');
        
        // Create a simple test Dockerfile
        $testDir = storage_path('docker_test');
        if (!file_exists($testDir)) {
            mkdir($testDir, 0755, true);
        }
        
        $testDockerfile = $testDir . '/Dockerfile';
        $testContent = "FROM alpine:latest\nRUN echo 'Docker test successful'\n";
        file_put_contents($testDockerfile, $testContent);
        
        $buildOutput = shell_exec("docker build -t docker-test {$testDir} 2>&1");
        
        if (strpos($buildOutput, 'Successfully built') !== false) {
            $this->info('✅ Docker build test successful');
            
            // Clean up test image
            shell_exec('docker rmi docker-test 2>/dev/null');
        } else {
            $this->error('❌ Docker build test failed');
            $this->line($buildOutput);
        }

        // Clean up test directory
        if (file_exists($testDir)) {
            shell_exec("rm -rf {$testDir}");
        }

        $this->newLine();
        $this->info('🎉 Docker system check completed!');

        return 0;
    }
} 