#!/bin/bash

# Deployment script for Kanban Testing Platform
# Run this script to deploy updates to production

set -e

# Configuration
APP_DIR="/var/www/kanban-testing"
BACKUP_DIR="/var/backups/kanban-testing"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")

echo "🚀 Starting deployment..."

# Create backup
echo "💾 Creating backup..."
sudo mkdir -p $BACKUP_DIR
sudo cp -r $APP_DIR $BACKUP_DIR/backup_$TIMESTAMP

# Update application files (assuming you're in the project directory)
echo "📂 Updating application files..."
sudo rsync -av --exclude='logs/' --exclude='database/' --exclude='.env' ./ $APP_DIR/

# Set proper permissions
echo "🔐 Setting permissions..."
sudo chown -R www-data:www-data $APP_DIR
sudo chmod -R 755 $APP_DIR
sudo chmod -R 777 $APP_DIR/logs
sudo chmod -R 777 $APP_DIR/uploads
sudo chmod 600 $APP_DIR/.env

# Run database migrations/setup if needed
echo "🗄️ Setting up database..."
cd $APP_DIR
sudo -u www-data php setup_database.php

# Clear any cache if you have one
echo "🧹 Clearing cache..."
# Add cache clearing commands here if needed

# Test PHP syntax
echo "🔍 Testing PHP syntax..."
sudo -u www-data php -l $APP_DIR/public/index.php

# Reload services
echo "🔄 Reloading services..."
sudo systemctl reload nginx
sudo systemctl reload php8.2-fpm

echo "✅ Deployment completed successfully!"
echo ""
echo "🔗 Your application should be available at: https://your-domain.com"
echo ""
echo "To rollback if needed:"
echo "sudo cp -r $BACKUP_DIR/backup_$TIMESTAMP/* $APP_DIR/"