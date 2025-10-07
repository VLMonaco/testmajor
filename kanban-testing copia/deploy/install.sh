#!/bin/bash

# Kanban Testing Platform - Server Setup Script
# Run this script on your VPS after connecting via SSH

set -e

echo "🚀 Setting up Kanban Testing Platform..."

# Update system
echo "📦 Updating system packages..."
sudo apt update && sudo apt upgrade -y

# Install required packages
echo "📦 Installing required packages..."
sudo apt install -y \
    nginx \
    php8.2-fpm \
    php8.2-mysql \
    php8.2-sqlite3 \
    php8.2-xml \
    php8.2-curl \
    php8.2-gd \
    php8.2-mbstring \
    php8.2-zip \
    php8.2-intl \
    mysql-server \
    certbot \
    python3-certbot-nginx \
    git \
    unzip \
    curl

# Configure PHP
echo "🐘 Configuring PHP..."
sudo sed -i 's/;cgi.fix_pathinfo=1/cgi.fix_pathinfo=0/' /etc/php/8.2/fpm/php.ini
sudo sed -i 's/upload_max_filesize = 2M/upload_max_filesize = 10M/' /etc/php/8.2/fpm/php.ini
sudo sed -i 's/post_max_size = 8M/post_max_size = 10M/' /etc/php/8.2/fpm/php.ini
sudo sed -i 's/max_execution_time = 30/max_execution_time = 300/' /etc/php/8.2/fpm/php.ini

# Create application directory
echo "📁 Creating application directory..."
sudo mkdir -p /var/www/kanban-testing
sudo chown -R www-data:www-data /var/www/kanban-testing

# Set up firewall
echo "🔥 Configuring firewall..."
sudo ufw allow 'Nginx Full'
sudo ufw allow OpenSSH
sudo ufw --force enable

# Start services
echo "🚀 Starting services..."
sudo systemctl start nginx
sudo systemctl start php8.2-fpm
sudo systemctl start mysql
sudo systemctl enable nginx
sudo systemctl enable php8.2-fpm
sudo systemctl enable mysql

echo "✅ Server setup completed!"
echo ""
echo "Next steps:"
echo "1. Upload your application files to /var/www/kanban-testing/"
echo "2. Configure your domain in /etc/nginx/sites-available/kanban-testing"
echo "3. Set up SSL with: sudo certbot --nginx -d your-domain.com"
echo "4. Configure your database"
echo ""
echo "Don't forget to:"
echo "- Update your DNS records to point to this server"
echo "- Configure your .env file with production settings"