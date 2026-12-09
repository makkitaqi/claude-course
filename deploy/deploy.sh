#!/usr/bin/env bash
# تحديث المنصة على الخادم بعد كل تعديل في المستودع.
# التشغيل بحساب مالك ملفات المنصة (لا root): bash deploy/deploy.sh
set -euo pipefail

# ملفات قابلة للكتابة للمجموعة www-data، فيتشاركها هذا الحساب وPHP والمجدول
umask 002

cd "$(dirname "$0")/.."

echo "→ وضع الصيانة"
php artisan down --retry=15 --refresh=15 || true

# أعد تشغيل المنصة حتى لو فشلت خطوة، كي لا تبقى في وضع الصيانة
trap 'php artisan up' EXIT

echo "→ جلب آخر نسخة"
git pull --ff-only

echo "→ مكتبات PHP"
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

echo "→ بناء الواجهة"
npm ci --no-audit --no-fund
npm run build

echo "→ ترحيل قاعدة البيانات"
php artisan migrate --force

echo "→ التخزين المؤقت للإعدادات والمسارات والقوالب"
php artisan optimize
php artisan filament:optimize

echo "✓ اكتمل التحديث"
