# نشر منصة «ذكاء» على الخادم

هذا الدليل لخادم **Ubuntu 24.04** جديد، بـ Nginx وPHP 8.3-FPM وMySQL كما في المواصفات. الأوامر تُنفَّذ بحساب له صلاحية `sudo`.
الملفات المساعدة في مجلد `deploy/` في المستودع.

## قبل البدء

| تحتاجه | ملاحظة |
| --- | --- |
| خادم VPS بنظام Ubuntu 24.04 | 2 جيجابايت ذاكرة على الأقل، ومساحة 25 جيجابايت. الفيديو لا يُخزَّن على الخادم بل في Cloudflare Stream. |
| نطاق (دومين) | أضف سجل `A` يشير إلى عنوان الخادم، للنطاق ولـ `www`. |
| دخول SSH إلى الخادم | بمفتاح لا بكلمة مرور إن أمكن. |
| حساب بريد SMTP | لرسائل التفعيل والمراجعة والشهادات (مثل Zoho Mail أو Amazon SES أو Brevo). |
| مفاتيح ماي فاتورة الفعلية | من بوابة التاجر. |
| مفاتيح Cloudflare Stream | انظر «ربط Cloudflare Stream» في README. |
| وصول الخادم إلى المستودع | المستودع خاص: أضف «Deploy key» للخادم في إعدادات المستودع على GitHub (قراءة فقط). |

> **الفرع:** الكود الحالي على فرع العمل. ادمجه في `main` أولاً، وانشر من `main`.

## 1. تجهيز الخادم

```sh
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server git unzip curl \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath php8.3-sqlite3

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Node.js 22 لبناء الواجهة
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs

# الجدار الناري: SSH وHTTP وHTTPS فقط
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

## 2. قاعدة البيانات

```sh
sudo mysql_secure_installation
sudo mysql
```

داخل MySQL (غيّر كلمة المرور):

```sql
CREATE DATABASE dhakaa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dhakaa'@'localhost' IDENTIFIED BY 'كلمة-مرور-قوية';
GRANT ALL PRIVILEGES ON dhakaa.* TO 'dhakaa'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## 3. جلب الكود

```sh
sudo mkdir -p /var/www/dhakaa
sudo chown $USER:www-data /var/www/dhakaa
git clone git@github.com:makkitaqi/claude-course.git /var/www/dhakaa
cd /var/www/dhakaa
git checkout main
```

## 4. ملف الإعدادات

```sh
cp deploy/env.production.example .env
nano .env
```

املأ كل القيم المعلّمة بـ «…»، وغيّر `example.com` إلى نطاقك في `APP_URL` و`CLOUDFLARE_STREAM_ALLOWED_ORIGINS` و`MAIL_FROM_ADDRESS`، واملأ حساب المدير الأول (`ADMIN_*`). ثم:

```sh
php artisan key:generate
```

## 5. التثبيت الأول

```sh
umask 002   # الملفات الجديدة قابلة للكتابة لمجموعة www-data
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force --seed   # الجداول، والأدوار، والمدير الأول، ومنهج الدورة
php artisan storage:link
php artisan optimize
php artisan filament:optimize
```

بعد نجاحه **احذف `ADMIN_PASSWORD` من `.env`**، ثم `php artisan optimize` مرة أخرى.

## 6. الصلاحيات

```sh
sudo chown -R $USER:www-data /var/www/dhakaa
sudo chmod -R ug+rwX storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} \;
```

## 7. Nginx وPHP

```sh
sudo cp deploy/nginx.conf /etc/nginx/sites-available/dhakaa
sudo sed -i 's/example.com/نطاقك.com/g' /etc/nginx/sites-available/dhakaa
sudo ln -s /etc/nginx/sites-available/dhakaa /etc/nginx/sites-enabled/dhakaa
sudo rm -f /etc/nginx/sites-enabled/default

sudo cp deploy/php.ini /etc/php/8.3/fpm/conf.d/99-dhakaa.ini

sudo nginx -t && sudo systemctl reload nginx
sudo systemctl restart php8.3-fpm
```

افتح `http://نطاقك.com` وتأكد أن الصفحة الرئيسية تظهر.

## 8. HTTPS

```sh
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d نطاقك.com -d www.نطاقك.com --redirect
```

يجدّد certbot الشهادة تلقائياً.

## 9. المجدول

يراجع طلبات الدفع المعلّقة كل خمس دقائق، ويأخذ نسخة احتياطية من قاعدة البيانات يومياً الساعة 3:10 فجراً.

```sh
sudo cp deploy/cron /etc/cron.d/dhakaa
sudo chmod 644 /etc/cron.d/dhakaa
```

## 10. الخدمات الخارجية

- **ماي فاتورة**: في بوابة التاجر فعّل الإشعارات (Webhook) على `https://نطاقك.com/payments/myfatoorah/webhook`. تأكد أن `MYFATOORAH_BASE_URL` هو رابط حسابك الفعلي.
- **Cloudflare Stream**: تأكد أن `CLOUDFLARE_STREAM_ALLOWED_ORIGINS` نطاقك نفسه، وإلا لن يعمل المشغّل.
- **البريد**: جرّب بإنشاء حساب طالب تجريبي ووصول رسالة التفعيل.

بعد أي تعديل في `.env`: `php artisan optimize`.

## 11. أول دخول للوحة الإدارة

1. افتح `https://نطاقك.com/admin` وادخل ببريد المدير.
2. اربط تطبيق المصادقة (Google Authenticator أو غيره) بمسح الرمز، و**احفظ رموز الاسترداد** في مكان آمن.
3. من **الدورات ← تعديل**: حدّد سعر الدورة.
4. من **الدروس**: ارفع فيديو كل درس.
5. من **الوحدات ← التمارين**: اكتب «المطلوب» لكل تمرين.
6. من **نص الشهادة**: اكتب اسم الموقّع وعاين الشهادة.

## 12. اختبار قبل الإعلان

- [ ] إنشاء حساب، ووصول بريد التفعيل، ومشاهدة الدرس التعريفي.
- [ ] الاشتراك بدفعة حقيقية صغيرة (أو بكوبون 100٪ مؤقت)، وانفتاح الدروس.
- [ ] تشغيل فيديو من الحاسب والجوال، وحفظ موضع المشاهدة.
- [ ] تسليم تمرين، ووصول التنبيه في اللوحة، والقبول، ووصول البريد للطالب.
- [ ] استرداد الدفعة التجريبية من بوابة ماي فاتورة، وسحب الوصول من **الطلاب**.

## النسخ الاحتياطي والاستعادة

النسخ اليومية في `storage/app/private/backups` وتُحذف بعد 14 يوماً (`BACKUP_KEEP_DAYS`). لنسخة يدوية:

```sh
php artisan backup:database
```

**انقل نسخة خارج الخادم دورياً**، ومعها مجلد `storage/app/private` (ملفات التمارين والشهادات)، مثلاً إلى جهازك:

```sh
scp -r user@الخادم:/var/www/dhakaa/storage/app/private ./dhakaa-backup-$(date +%F)
```

الاستعادة:

```sh
gunzip -c storage/app/private/backups/db-التاريخ.sql.gz | mysql -u dhakaa -p dhakaa
```

## التحديثات

بعد دمج أي تعديل في `main`:

```sh
cd /var/www/dhakaa
bash deploy/deploy.sh
```

يضع المنصة في وضع الصيانة ثوانيَ، ويجلب الكود، ويثبّت المكتبات، ويبني الواجهة، ويرحّل قاعدة البيانات، ثم يعيدها للعمل.

## المراقبة

- `https://نطاقك.com/up` يعيد 200 إن كانت المنصة تعمل (يصلح لخدمات المراقبة مثل UptimeRobot).
- الأخطاء في `storage/logs/laravel-التاريخ.log`.

## ملاحظات

- **Cloudflare أمام النطاق**: إن فعّلت «Proxy» (السحابة البرتقالية) في Cloudflare DNS فأخبرني، لأن المنصة تحتاج حينها لضبط الثقة بالوكيل حتى تتعرف على HTTPS وعنوان الزائر الصحيح.
- **بديل أسهل للإدارة**: خدمات مثل Laravel Forge أو Ploi تنفّذ الخطوات 1 و2 و6 إلى 9 من واجهتها مقابل اشتراك شهري، ويبقى عليك ملف `.env` وخطوة التثبيت الأول.
