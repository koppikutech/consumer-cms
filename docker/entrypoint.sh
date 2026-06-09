#!/bin/sh

# Navigate to the source directory and copy contents
echo "Copying files from /var/www/app to /var/www/html"
cd /var/www/app
cp -r . /var/www/html

# Change to the new directory
cd /var/www/html

echo "Clearing cache..."
php artisan optimize

echo "Starting Supervisor..."
/usr/bin/supervisord -c /etc/supervisor/supervisord.conf

# Check if we should run as scheduler service or web service
if [ "$1" = "scheduler" ]; then
    echo "Starting Laravel Scheduler..."
    php artisan schedule:work
    tail -f /dev/null
else
    echo "Running database migrations and seeders..."
    php artisan migrate
    php artisan db:seed

    # Start PHP-FPM in the foreground
    echo "Starting PHP-FPM..."
    /usr/local/sbin/php-fpm
fi
