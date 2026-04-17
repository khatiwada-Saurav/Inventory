#!/bin/bash

# This script runs every time the PHP container starts.

echo "⏳ Waiting for MySQL to be ready..."
until php -r "new PDO('mysql:host=${DB_HOST:-mysql};dbname=${DB_DATABASE}', '${DB_USERNAME}', '${DB_PASSWORD}');" 2>/dev/null; do
    echo "   MySQL not ready yet, retrying in 3s..."
    sleep 3
done
echo "✅ MySQL is ready!"

echo "🔑 Granting tenant database privileges to ${DB_USERNAME}..."
php -r "
try {
    \$pdo = new PDO('mysql:host=${DB_HOST:-mysql}', 'root', 'rootpassword');
    \$pdo->exec(\"GRANT ALL PRIVILEGES ON *.* TO '${DB_USERNAME:-inventory_user}'@'%' WITH GRANT OPTION\");
    \$pdo->exec('FLUSH PRIVILEGES');
    echo '✅ Privileges granted.' . PHP_EOL;
} catch (Exception \$e) {
    echo '⚠️  Could not grant privileges (non-fatal): ' . \$e->getMessage() . PHP_EOL;
}
" 2>/dev/null || true

echo "📦 Running migrations..."
php artisan migrate --force

if [ $? -ne 0 ]; then
    echo "❌ Migration failed. Check the logs above."
    exit 1
fi

echo "🌱 Seeding database..."
php artisan db:seed --force

echo "🔗 Creating storage symlink..."
php artisan storage:link --force 2>/dev/null || true

echo "⚡ Clearing config cache..."
php artisan config:clear
php artisan route:clear

echo "🚀 Starting PHP-FPM..."
exec php-fpm
