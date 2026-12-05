#!/bin/bash

# Laravel Queue Worker Setup Script
# This script sets up queue workers to run continuously

echo "🚀 Setting up Laravel Queue Workers..."

# Get the project directory
PROJECT_DIR="/www/wwwroot/vision-admin.softwerak.com"
USER="www"

# Check if project directory exists
if [ ! -d "$PROJECT_DIR" ]; then
    echo "❌ Project directory not found: $PROJECT_DIR"
    exit 1
fi

# Create log directory if it doesn't exist
mkdir -p "$PROJECT_DIR/storage/logs"

# Method 1: Try Supervisor (Recommended)
if command -v supervisorctl &> /dev/null; then
    echo "📦 Setting up Supervisor..."
    
    # Create supervisor config
    cat > /tmp/laravel-worker.conf << EOF
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php $PROJECT_DIR/artisan queue:work --queue=docker-builds,docker-containers,default --tries=3 --timeout=1800 --sleep=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=$USER
numprocs=2
redirect_stderr=true
stdout_logfile=$PROJECT_DIR/storage/logs/worker.log
stopwaitsecs=3600
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=10

[program:laravel-scheduler]
process_name=%(program_name)s_%(process_num)02d
command=php $PROJECT_DIR/artisan schedule:work
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=$USER
numprocs=1
redirect_stderr=true
stdout_logfile=$PROJECT_DIR/storage/logs/scheduler.log
stopwaitsecs=3600
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=10
EOF

    # Copy config to supervisor
    sudo cp /tmp/laravel-worker.conf /etc/supervisor/conf.d/
    
    # Update supervisor
    sudo supervisorctl reread
    sudo supervisorctl update
    
    # Start workers
    sudo supervisorctl start laravel-worker:*
    sudo supervisorctl start laravel-scheduler:*
    
    echo "✅ Supervisor setup complete!"
    echo "📊 Check status: sudo supervisorctl status"
    
# Method 2: Try systemd
elif command -v systemctl &> /dev/null; then
    echo "📦 Setting up systemd service..."
    
    # Create systemd service
    cat > /tmp/laravel-queue.service << EOF
[Unit]
Description=Laravel Queue Worker
After=network.target

[Service]
Type=simple
User=$USER
Group=$USER
Restart=always
RestartSec=3
WorkingDirectory=$PROJECT_DIR
ExecStart=/usr/bin/php $PROJECT_DIR/artisan queue:work --queue=docker-builds,docker-containers,default --tries=3 --timeout=1800 --sleep=3 --max-time=3600
StandardOutput=append:$PROJECT_DIR/storage/logs/worker.log
StandardError=append:$PROJECT_DIR/storage/logs/worker.log

[Install]
WantedBy=multi-user.target
EOF

    # Copy service file
    sudo cp /tmp/laravel-queue.service /etc/systemd/system/
    
    # Reload and start
    sudo systemctl daemon-reload
    sudo systemctl enable laravel-queue
    sudo systemctl start laravel-queue
    
    echo "✅ systemd setup complete!"
    echo "📊 Check status: sudo systemctl status laravel-queue"

# Method 3: Fallback to nohup
else
    echo "📦 Setting up with nohup (fallback method)..."
    
    # Kill any existing workers
    pkill -f "queue:work" || true
    
    # Start new workers
    cd "$PROJECT_DIR"
    nohup php artisan queue:work --queue=docker-builds,docker-containers,default --tries=3 --timeout=1800 > storage/logs/worker.log 2>&1 &
    
    echo "✅ nohup setup complete!"
    echo "📊 Check if running: ps aux | grep 'queue:work'"
fi

# Set proper permissions
sudo chown -R $USER:$USER "$PROJECT_DIR/storage/logs"

echo ""
echo "🎉 Queue worker setup complete!"
echo ""
echo "📋 Useful commands:"
echo "  - Check queue status: php artisan queue:work --once"
echo "  - View failed jobs: php artisan queue:failed"
echo "  - Clear failed jobs: php artisan queue:flush"
echo "  - View logs: tail -f storage/logs/worker.log"
echo ""
echo "🔧 If using Supervisor:"
echo "  - Status: sudo supervisorctl status"
echo "  - Restart: sudo supervisorctl restart laravel-worker:*"
echo "  - Stop: sudo supervisorctl stop laravel-worker:*"
echo ""
echo "🔧 If using systemd:"
echo "  - Status: sudo systemctl status laravel-queue"
echo "  - Restart: sudo systemctl restart laravel-queue"
echo "  - Stop: sudo systemctl stop laravel-queue" 