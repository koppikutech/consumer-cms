#!/bin/bash

# Step 1: Pull the latest changes
if ! git diff-index --quiet HEAD --; then
    echo "WARNING: You have staged or uncommitted changes."
    echo "This will pull the latest changes from the develop branch and will overwrite local changes."
    read -p "Do you want to continue? (y/n): " confirm
    if [ "$confirm" != "y" ]; then
        echo "Exiting deployment..."
        exit 1
    fi
fi


echo "New commits to be merged:"
git log HEAD..origin/develop --oneline

echo "Pulling latest changes from develop branch..."
git checkout .
git pull origin develop --rebase

# Step 2: Set correct permissions for critical directories
echo "Setting correct permissions for public, storage, and cache directories..."
sudo chmod -R 775 public
sudo chmod -R 775 storage
sudo chmod -R 775 storage/logs
sudo chmod -R 775 bootstrap/cache
sudo chmod -R 775 vendor

# Step 3: Install/update PHP dependencies
echo "Installing/updating composer dependencies..."
composer install --no-interaction --prefer-dist --optimize-autoloader

# Step 4: Run database migrations
echo "Running database migrations..."
php artisan migrate --force

# Step 5: Clear and cache configurations and routes
echo "Clearing and caching config, routes, and views..."
php artisan config:clear
php artisan config:cache
php artisan route:clear
php artisan route:cache
php artisan view:clear
php artisan view:cache

# clears package-lock.json and chmod 
git checkout .

echo "Deployment completed successfully!"