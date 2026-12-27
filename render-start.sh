#!/bin/bash
set -e

# Clear any cached configuration
php artisan config:clear || true

# Run database migrations safely
php artisan migrate --force || true

# Ensure uploads directory exists and is writable
mkdir -p /var/www/html/public/uploads/banners /var/www/html/public/uploads/avatars /var/www/html/public/uploads/road_radio
chown -R www-data:www-data /var/www/html/public/uploads
chmod -R 777 /var/www/html/public/uploads

# Seed database with initial borders & demo data if tables are empty
php artisan db:seed --force || true

# Update Apache port to listen to Render's PORT environment variable
PORT="${PORT:-80}"
sed -i "s/80/$PORT/g" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

# Start Apache in foreground
exec apache2-foreground
