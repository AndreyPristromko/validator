#!/bin/bash
set -e

# Wait for database to be ready
until PGPASSWORD=postgres psql -h qolio_ai_validation_db -U postgres -d qolio_ai_validation_db -c '\q'; do
  echo "Postgres is unavailable - sleeping"
  sleep 1
done

echo "Postgres is up - executing migrations"

# Install dependencies
composer install

# Create necessary directories
mkdir -p public
mkdir -p migrations

# Copy migration to database container and apply it
docker cp migrations/001_create_messages_table.sql qolio_ai_validation_db:/tmp/
docker exec qolio_ai_validation_db psql -U postgres -d qolio_ai_validation_db -f /tmp/001_create_messages_table.sql

# Set permissions
chown -R www-data:www-data /var/www/html
chmod -R 755 /var/www/html

# Start PHP-FPM
php-fpm 