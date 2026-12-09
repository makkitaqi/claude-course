#!/usr/bin/env bash
# تحديث المنصة على الخادم إلى آخر نسخة من فرعها (main).
#
# يدوياً، بحساب المنصة (لا root):  sudo -iu dhakaa bash /var/www/dhakaa/deploy/deploy.sh
# تلقائياً: يستدعيه GitHub Actions عبر SSH بعد نجاح الاختبارات، ويرسل رقم النسخة (commit) التي اختُبرت،
# فلا يُنشر إلا ما نجحت اختباراته وكان على الفرع نفسه. انظر «النشر التلقائي من GitHub» في docs/deployment.md.
set -euo pipefail

# ملفات قابلة للكتابة للمجموعة www-data، فيتشاركها هذا الحساب وPHP والمجدول
umask 002

cd "$(dirname "$0")/.."
self="$PWD/deploy/deploy.sh"

# المرحلة الأولى: تحديد النسخة وجلبها. المرحلة الثانية تعمل بالنسخة الجديدة من هذا الملف (exec أدناه)،
# فأي تعديل على خطوات النشر يسري في النشر نفسه الذي جاء به.
if [[ "${DHAKAA_DEPLOY_STAGE:-}" != build ]]; then
    # من GitHub Actions يصل رقم النسخة في SSH_ORIGINAL_COMMAND (المفتاح مقيّد بتشغيل هذا الملف فقط)
    requested="${1:-${SSH_ORIGINAL_COMMAND:-}}"
    if [[ -n "$requested" && ! "$requested" =~ ^[0-9a-f]{40}$ ]]; then
        echo "✗ رقم النسخة غير صالح: يُقبل رقم commit كامل فقط" >&2
        exit 2
    fi

    branch="$(git symbolic-ref --short HEAD)"
    echo "→ جلب آخر نسخة من الفرع $branch"
    git fetch --quiet origin "$branch"

    target="${requested:-origin/$branch}"
    if ! git merge-base --is-ancestor "$target" "origin/$branch" 2>/dev/null; then
        echo "✗ النسخة $target ليست على الفرع $branch في GitHub، فلن تُنشر" >&2
        exit 2
    fi

    echo "→ وضع الصيانة"
    php artisan down --render="errors::503" --retry=30 --refresh=15 || true

    # أعد تشغيل المنصة حتى لو فشلت خطوة، كي لا تبقى في وضع الصيانة
    trap 'php artisan up' EXIT

    if git merge-base --is-ancestor "$target" HEAD; then
        # وصل طلب نشر لنسخة أقدم مما على الخادم (نُشرت بعدها نسخة أحدث): لا رجوع، تُعاد بقية الخطوات فقط
        echo "→ المنصة على هذه النسخة أو أحدث منها"
    else
        echo "→ الانتقال إلى $(git rev-parse --short "$target")"
        git merge --ff-only --quiet "$target"
    fi

    DHAKAA_DEPLOY_STAGE=build exec bash "$self"
fi

trap 'php artisan up' EXIT

echo "→ مكتبات PHP"
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-progress

echo "→ بناء الواجهة"
npm ci --no-audit --no-fund --loglevel=error
npm run build

echo "→ ترحيل قاعدة البيانات"
php artisan migrate --force

echo "→ التخزين المؤقت للإعدادات والمسارات والقوالب"
php artisan optimize
php artisan filament:optimize

echo "✓ اكتمل التحديث إلى $(git log -1 --format='%h  %s')"
