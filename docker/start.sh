#!/usr/bin/env bash
set -e

# Ensure .env and APP_KEY exist for production container
if [ ! -f .env ]; then
    cp .env.example .env
fi

if [ -z "${APP_KEY}" ]; then
    php artisan key:generate --force
fi

# Ensure SQLite file exists when using sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
fi

# Ensure writable directories
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache

# Run migrations
php artisan migrate --force

# Seed dataset once if movies table is empty
MOVIE_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\Film::count();" 2>/dev/null || echo "0")
if [ "$MOVIE_COUNT" = "0" ]; then
    echo "Seeding User 1 MovieLens dataset (232 movies & 232 ratings)..."
    php artisan db:seed --force
fi

# Cache config, routes, and views for fast production performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Fetch missing Wikipedia movie posters in background so startup stays instant
php artisan films:fetch-posters --limit=250 > storage/logs/posters.log 2>&1 &

# Start Laravel HTTP server on Render/Railway PORT
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
