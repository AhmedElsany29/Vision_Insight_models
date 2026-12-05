# Vision AI Queue System Setup Guide

## Overview

The Vision AI system now uses Laravel's queue system to handle long-running AI processing jobs asynchronously. This prevents timeout issues and data loss during processing.

## Features

-   **Asynchronous Processing**: AI jobs run in the background
-   **Job Status Tracking**: Monitor job progress in real-time
-   **Automatic Retries**: Failed jobs retry up to 3 times with exponential backoff
-   **Error Handling**: Comprehensive error logging and recovery
-   **Resource Management**: Proper cleanup of temporary files

## Queue Configuration

### 1. Database Setup

The queue uses the database driver. Ensure you have the required tables:

```bash
# Create queue tables
php artisan queue:table
php artisan queue:failed-table

# Run migrations
php artisan migrate
```

### 2. Environment Configuration

Update your `.env` file:

```env
QUEUE_CONNECTION=database
QUEUE_FAILED_DRIVER=database-uuids
```

### 3. Start Queue Worker

Start the queue worker to process jobs:

```bash
# Start queue worker (development)
php artisan queue:work

# Start queue worker (production - with supervisor)
php artisan queue:work --daemon --sleep=3 --tries=3 --max-time=3600
```

### 4. Supervisor Configuration (Production)

For production, use Supervisor to keep the queue worker running:

```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/your/project/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/your/project/storage/logs/worker.log
stopwaitsecs=3600
```

## API Endpoints

### Submit AI Processing Job

```http
POST /api/visionai/jobs
Content-Type: application/json
Authorization: Bearer {token}

{
    "model_id": 1,
    "folder_ids": [1, 2, 3],
    "file_ids": [10, 11, 12],
    "tags": ["car", "person"]
}
```

**Response:**

```json
{
    "message": "AI processing job has been queued successfully",
    "job_id": 123,
    "status": "queued",
    "estimated_time": "Processing will start shortly. You can check the status using the job ID.",
    "files_count": 15
}
```

### Check Job Status

```http
GET /api/visionai/job/status?job_id=123
Authorization: Bearer {token}
```

**Response:**

```json
{
    "id": 123,
    "status": "processing",
    "created_at": "2025-07-10T14:30:25.000000Z",
    "updated_at": "2025-07-10T14:31:00.000000Z",
    "model": {
        "id": 1,
        "name": "YOLO Object Detection"
    },
    "total_storage": 52428800,
    "total_storage_mb": 50.0,
    "message": "Job is currently being processed by AI model",
    "estimated_completion": "Processing time depends on file count and model complexity"
}
```

### Get All Jobs

```http
GET /api/visionai/jobs
Authorization: Bearer {token}
```

**Response:**

```json
{
    "jobs": [
        {
            "id": 123,
            "status": "completed",
            "total_storage": 52428800,
            "total_storage_mb": 50.0,
            "created_at": "2025-07-10T14:30:25.000000Z",
            "model": {
                "id": 1,
                "name": "YOLO Object Detection"
            },
            "processed_files": 15,
            "labels_found": 5
        }
    ]
}
```

## Job Statuses

-   **`queued`**: Job is waiting in the queue
-   **`processing`**: Job is currently being processed
-   **`completed`**: Job completed successfully
-   **`failed`**: Job failed (check error details)

## Testing the Queue

### Test Queue Command

```bash
# Test with default user and model
php artisan queue:test-vision-ai

# Test with specific user and model
php artisan queue:test-vision-ai --user-id=2 --model-id=3
```

### Monitor Queue

```bash
# Check queue status
php artisan queue:monitor

# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

## Queue Worker Management

### Start Worker

```bash
php artisan queue:work
```

### Stop Worker

```bash
# Graceful shutdown
php artisan queue:restart

# Force stop (if needed)
pkill -f "queue:work"
```

### Monitor Worker

```bash
# Check if worker is running
ps aux | grep "queue:work"

# View worker logs
tail -f storage/logs/laravel.log
```

## Error Handling

### Failed Jobs

Failed jobs are automatically logged and can be retried:

```bash
# List failed jobs
php artisan queue:failed

# Retry specific failed job
php artisan queue:retry {job_id}

# Retry all failed jobs
php artisan queue:retry all

# Clear failed jobs
php artisan queue:flush
```

### Common Issues

1. **Queue Worker Not Running**

    - Start the worker: `php artisan queue:work`
    - Check logs: `tail -f storage/logs/laravel.log`

2. **Jobs Stuck in Queue**

    - Restart worker: `php artisan queue:restart`
    - Check database: `SELECT * FROM queued_jobs WHERE reserved_at IS NOT NULL`

3. **Memory Issues**
    - Reduce batch size: `php artisan queue:work --max-jobs=100`
    - Increase memory limit in PHP configuration

## Performance Optimization

### Queue Configuration

```php
// config/queue.php
'database' => [
    'driver' => 'database',
    'table' => 'queued_jobs',
    'queue' => 'default',
    'retry_after' => 300, // 5 minutes
    'after_commit' => false,
],
```

### Worker Configuration

```bash
# Multiple workers for high load
php artisan queue:work --queue=high,default,low --timeout=300

# Process specific queue
php artisan queue:work --queue=vision-ai
```

## Monitoring and Logging

### Log Files

-   **Application Logs**: `storage/logs/laravel.log`
-   **Queue Worker Logs**: `storage/logs/worker.log` (if using supervisor)
-   **Failed Jobs**: `failed_jobs` table

### Metrics to Monitor

-   Queue length: `SELECT COUNT(*) FROM queued_jobs`
-   Failed jobs: `SELECT COUNT(*) FROM failed_jobs`
-   Processing time: Monitor job timestamps
-   Memory usage: Monitor worker process memory

## Security Considerations

1. **Job Data**: Job data is serialized in the database - ensure sensitive data is encrypted
2. **Access Control**: Only authenticated users can submit jobs
3. **Rate Limiting**: Consider implementing rate limiting for job submission
4. **Resource Limits**: Monitor and limit job processing time and memory usage

## Troubleshooting

### Job Not Processing

1. Check if queue worker is running
2. Verify queue configuration
3. Check database connection
4. Review application logs

### Job Failing Repeatedly

1. Check job error logs
2. Verify AI model container is running
3. Check file permissions
4. Review memory and timeout settings

### Performance Issues

1. Increase number of workers
2. Optimize database queries
3. Use Redis for queue (if available)
4. Monitor system resources
