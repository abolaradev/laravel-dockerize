#!/bin/sh

set -e

echo "Starting Laravel application..."

# Ensure Laravel writable directories are owned by the PHP-FPM user.
chown -R www-data:www-data storage bootstrap/cache

# Clear cached Laravel configuration to apply updated environment values.
php artisan config:clear

# Run pending database migrations.
php artisan migrate --force

echo "Laravel initialization completed."

# Replace the current process with the requested command.
exec "$@"