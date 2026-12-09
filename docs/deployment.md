# نشر منصة «ذكاء» على الخادم

هذا الدليل لخادم **Ubuntu 24.04** جديد، بـ Nginx وPHP 8.3-FPM وMySQL كما في المواصفات. الأوامر تُنفَّذ بحساب له صلاحية `sudo`
(أو `root`)، إلا ما يُذكر أنه بحساب المنصة `dhakaa`. الملفات المساعدة في مجلد `deploy/` في المستودع.

بعد التثبيت الأول يتحدّث الخادم تلقائياً مع كل تعديل يصل إلى فرع `main` على GitHub (الخطوة 10).

## قبل البدء

| تحتاجه | ملاحظة |
| --- | --- |
| خادم VPS بنظام Ubuntu 24.04 | 2 جيجابايت ذاكرة على الأقل، ومساحة 25 جيجابايت. الفيديو لا يُخزَّن على الخادم بل في Cloudflare Stream. |
| نطاق (دومين) | أضف سجل `A` يشير إلى عنوان الخادم، للنطاق ولـ `www`. أو نطاقاً فرعياً مثل `dhakaa.example.com` بسجل `A` واحد. |
| دخول SSH إلى الخادم | بمفتاح لا بكلمة مرور إن أمكن. |
| حساب بريد SMTP | لرسائل التفعيل والمراجعة والشهادات (مثل Zoho Mail أو Amazon SES أو Brevo). |
| مفاتيح ماي فاتورة الفعلية | من بوابة التاجر. |
| مفاتيح Cloudflare Stream | انظر «ربط Cloudflare Stream» في README. |
| وصول الخادم إلى المستودع | المستودع **عام** حالياً، فيجلبه الخادم بلا مفتاح. إن جعلته خاصاً فانظر «إن جعلت المستودع خاصاً» في آخر الدليل. |

> **الفرع:** الخادم ينشر فرع `main` فقط. كل تعديل يُدمج فيه يصل إلى الطلاب.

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

# الجدار الناري: SSH وHTTP وHTTPS فقط.
# إن كان SSH على منفذ غير 22 فاسمح به أولاً (sudo ufw allow رقم-المنفذ/tcp) وإلا انقطع اتصالك بالخادم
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

## 3. حساب المنصة وجلب الكود

حساب `dhakaa` يملك ملفات المنصة ويُجري التحديثات، بلا كلمة مرور ولا صلاحية `sudo`:

```sh
sudo useradd -m -s /bin/bash -G www-data dhakaa
sudo mkdir -p /var/www/dhakaa
sudo chown dhakaa:www-data /var/www/dhakaa
```

ثم افتح جلسة بحساب المنصة، وتبقى فيها للخطوتين 4 و5:

```sh
sudo -iu dhakaa
git clone --branch main https://github.com/makkitaqi/dhakaa-courses.git /var/www/dhakaa
cd /var/www/dhakaa
```

## 4. ملف الإعدادات (بحساب dhakaa)

```sh
cp deploy/env.production.example .env
chmod 640 .env   # أسرار المنصة: لا يقرؤها إلا حسابها وPHP
nano .env
```

- غيّر `example.com` إلى نطاقك في `APP_URL` و`CLOUDFLARE_STREAM_ALLOWED_ORIGINS` و`MAIL_FROM_ADDRESS`.
- `DB_PASSWORD`: كلمة مرور قاعدة البيانات من الخطوة 2.
- حساب المدير الأول (`ADMIN_*`): بريدك، واسمك، وجوالك بصيغة `05XXXXXXXX`، وكلمة مرور قوية.
- **البريد:** إن لم يتوفر حساب SMTP بعد فاجعل `MAIL_MAILER=log` مؤقتاً، فتُكتب الرسائل في السجل بدل أن يفشل التسجيل.
- **ماي فاتورة وCloudflare:** إن لم تتوفر مفاتيحها بعد فاتركها فارغة. رفع الفيديو يظهر غير مفعّل حتى تضيفها،
  والدورة لا تُعرض للبيع ما دام سعرها صفراً، فأضف مفتاح ماي فاتورة قبل أن تحدّد السعر.

ضع أي قيمة فيها مسافة أو رمز `#` بين علامتي تنصيص، مثل `DB_PASSWORD="..."`.

## 5. التثبيت الأول (بحساب dhakaa)

```sh
umask 002   # الملفات الجديدة قابلة للكتابة لمجموعة www-data
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate
npm ci && npm run build
php artisan migrate --force --seed   # الجداول، والأدوار، والمدير الأول، ومنهج الدورة
php artisan storage:link
php artisan optimize
php artisan filament:optimize
```

بعد نجاحه **احذف `ADMIN_PASSWORD` من `.env`**، ثم `php artisan optimize` مرة أخرى، ثم `exit` للعودة إلى حسابك.

## 6. الصلاحيات

```sh
cd /var/www/dhakaa
sudo chown -R dhakaa:www-data /var/www/dhakaa
sudo chmod -R ug+rwX storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} \;
```

## 7. Nginx وPHP

```sh
sudo cp deploy/nginx.conf /etc/nginx/sites-available/dhakaa
sudo sed -i 's/example.com/نطاقك.com/g' /etc/nginx/sites-available/dhakaa
# نطاق فرعي بلا www؟ اجعل server_name النطاق وحده:
# sudo sed -i 's/server_name .*;/server_name نطاقك.com;/' /etc/nginx/sites-available/dhakaa
# بامتداد .conf: بعض الخوادم تقرأ من sites-enabled الملفات المنتهية به فقط
sudo ln -s /etc/nginx/sites-available/dhakaa /etc/nginx/sites-enabled/dhakaa.conf
sudo rm -f /etc/nginx/sites-enabled/default

sudo cp deploy/php.ini /etc/php/8.3/fpm/conf.d/99-dhakaa.ini
# ملفات PHP الجديدة قابلة للكتابة لحساب المنصة، فلا تتعطل التحديثات بسبب صلاحيات
sudo mkdir -p /etc/systemd/system/php8.3-fpm.service.d
sudo cp deploy/php-fpm-umask.conf /etc/systemd/system/php8.3-fpm.service.d/umask.conf
sudo systemctl daemon-reload

sudo nginx -t && sudo systemctl reload nginx
sudo systemctl restart php8.3-fpm
```

افتح `http://نطاقك.com` وتأكد أن الصفحة الرئيسية تظهر.

## 8. HTTPS

يحتاج أن يكون سجل `A` للنطاق يشير إلى الخادم فعلاً (تحقق بـ `ping نطاقك.com`).

```sh
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d نطاقك.com -d www.نطاقك.com --redirect
```

للنطاق الفرعي احذف `-d www.نطاقك.com`، فلا سجل له.

يجدّد certbot الشهادة تلقائياً.

## 9. المجدول

يراجع طلبات الدفع المعلّقة كل خمس دقائق، ويأخذ نسخة احتياطية من قاعدة البيانات يومياً الساعة 3:10 فجراً.

```sh
sudo cp deploy/cron /etc/cron.d/dhakaa
sudo chmod 644 /etc/cron.d/dhakaa
```

## 10. النشر التلقائي من GitHub

بعد هذه الخطوة، كل تعديل يُدمج في `main` على GitHub:

1. تُشغَّل عليه اختبارات المنصة كلها على GitHub.
2. إن نجحت، يتصل GitHub بالخادم ويشغّل `deploy/deploy.sh` على النسخة نفسها التي اختُبرت. إن فشلت لا يتغير الخادم.
3. تتوقف المنصة دقيقة أو دقيقتين تقريباً بصفحة «نحدّث المنصة الآن»، ثم تعود وحدها.

**أ. مفتاح النشر على الخادم:** شغّل هذا الأمر مرة واحدة:

```sh
sudo -iu dhakaa bash /var/www/dhakaa/deploy/github-deploy-key.sh
```

ينشئ مفتاح SSH خاصاً بـ GitHub ويضيفه إلى حساب `dhakaa`، مقيّداً بتشغيل سكربت النشر فقط: لا يفتح طرفية ولا ينفّذ أي أمر آخر،
فلو تسرّب لا يستطيع صاحبه إلا تحديث المنصة إلى نسخة موجودة على `main`. ثم يطبع ثلاث قيم.

**ب. الأسرار في GitHub:** افتح المستودع ← **Settings** ← **Secrets and variables** ← **Actions** ← **New repository secret**،
وأنشئ سراً لكل قيمة طبعها الأمر، بالاسم نفسه:

| الاسم | القيمة |
| --- | --- |
| `DEPLOY_SSH_TARGET` | حساب المنصة وعنوان الخادم، مثل `dhakaa@203.0.113.10`. استخدم عنوان IP لا النطاق، خصوصاً إن كان النطاق خلف Cloudflare. |
| `DEPLOY_SSH_HOST_KEY` | بصمة الخادم، تبدأ بـ `dhakaa-server ssh-ed25519`. بها يتأكد GitHub أنه يتصل بخادمك لا بخادم ينتحل عنوانه. |
| `DEPLOY_SSH_KEY` | المفتاح الخاص كاملاً، من سطر `BEGIN` إلى سطر `END`. لا يُحفظ على الخادم، فانسخه فور ظهوره. |
| `DEPLOY_SSH_PORT` | اختياري: رقم منفذ SSH إن لم يكن 22. |

**ج. التجربة:** في GitHub افتح **Actions** ← **Deploy** ← **Run workflow** على فرع `main`. تظهر خطوات النشر مباشرة،
وتنتهي بسطر «✓ اكتمل التحديث». بعدها يعمل النشر وحده مع كل دمج في `main`.

**إن فشل النشر** (علامة حمراء في **Actions**، ويصلك بريد من GitHub): المنصة تعود للعمل بالنسخة السابقة غالباً، وافتح سجل الخطوة الفاشلة:

| الرسالة | السبب |
| --- | --- |
| `Host key verification failed` | قيمة `DEPLOY_SSH_HOST_KEY` ناقصة أو لخادم آخر. أعد الخطوة (أ). |
| `Permission denied (publickey)` | `DEPLOY_SSH_KEY` ناقص، أو `DEPLOY_SSH_TARGET` باسم حساب غير `dhakaa`، أو إعداد SSH في الخادم يقصر الدخول على حسابات بعينها (`AllowUsers`). |
| `Connection timed out` | منفذ SSH مغلق أمام الإنترنت، أو رقمه ليس 22 ولم تضف `DEPLOY_SSH_PORT`. |
| `Your local changes … would be overwritten` | عُدّل ملف على الخادم مباشرة. لا تعدّل الكود على الخادم، بل في GitHub. |
| خطأ في `composer` أو `npm` | غالباً نفاد الذاكرة أو المساحة على الخادم. |

**تنبيه أمني:** من يستطيع الدمج في `main` يستطيع تشغيل كود على الخادم. أبقِ صلاحية الكتابة في المستودع لك وحدك،
وإن تسرّب المفتاح فأعد الخطوة (أ)، فهي تلغي المفتاح القديم وتنشئ غيره.

## 11. الخدمات الخارجية

- **ماي فاتورة**: في بوابة التاجر فعّل الإشعارات (Webhook) على `https://نطاقك.com/payments/myfatoorah/webhook`. تأكد أن `MYFATOORAH_BASE_URL` هو رابط حسابك الفعلي.
- **Cloudflare Stream**: تأكد أن `CLOUDFLARE_STREAM_ALLOWED_ORIGINS` نطاقك نفسه، وإلا لن يعمل المشغّل.
- **البريد**: جرّب بإنشاء حساب طالب تجريبي ووصول رسالة التفعيل.

الإعدادات في `.env` تُعدَّل بحساب المنصة، وبعد أي تعديل:

```sh
sudo -iu dhakaa
cd /var/www/dhakaa && nano .env && php artisan optimize
```

## 12. أول دخول للوحة الإدارة

1. افتح `https://نطاقك.com/admin` وادخل ببريد المدير.
2. اربط تطبيق المصادقة (Google Authenticator أو غيره) بمسح الرمز، و**احفظ رموز الاسترداد** في مكان آمن.
3. من **الدورات ← تعديل**: حدّد سعر الدورة.
4. من **الدروس**: ارفع فيديو كل درس.
5. من **الوحدات ← التمارين**: اكتب «المطلوب» لكل تمرين.
6. من **نص الشهادة**: اكتب اسم الموقّع وعاين الشهادة.

## 13. اختبار قبل الإعلان

- [ ] إنشاء حساب، ووصول بريد التفعيل، ومشاهدة الدرس التعريفي.
- [ ] الاشتراك بدفعة حقيقية صغيرة (أو بكوبون 100٪ مؤقت)، وانفتاح الدروس.
- [ ] تشغيل فيديو من الحاسب والجوال، وحفظ موضع المشاهدة.
- [ ] تسليم تمرين، ووصول التنبيه في اللوحة، والقبول، ووصول البريد للطالب.
- [ ] استرداد الدفعة التجريبية من بوابة ماي فاتورة، وسحب الوصول من **الطلاب**.

## النسخ الاحتياطي والاستعادة

النسخ اليومية في `storage/app/private/backups` وتُحذف بعد 14 يوماً (`BACKUP_KEEP_DAYS`). لنسخة يدوية:

```sh
sudo -iu dhakaa php /var/www/dhakaa/artisan backup:database
```

**انقل نسخة خارج الخادم دورياً**، ومعها مجلد `storage/app/private` (ملفات التمارين والشهادات)، مثلاً إلى جهازك:

```sh
scp -r حسابك@الخادم:/var/www/dhakaa/storage/app/private ./dhakaa-backup-$(date +%F)
```

الاستعادة:

```sh
gunzip -c /var/www/dhakaa/storage/app/private/backups/db-التاريخ.sql.gz | mysql -u dhakaa -p dhakaa
```

## التحديثات

تلقائية بعد الخطوة 10. للتحديث يدوياً (إن لم تفعّل النشر التلقائي، أو لإعادة نشر بعد إصلاح مشكلة في الخادم):

```sh
sudo -iu dhakaa bash /var/www/dhakaa/deploy/deploy.sh
```

يجلب آخر نسخة من `main`، ويضع المنصة في وضع الصيانة، ويثبّت المكتبات، ويبني الواجهة، ويرحّل قاعدة البيانات، ثم يعيدها للعمل.
لا تشغّله بـ `root` ولا بحسابك: الملفات ملك `dhakaa`.

## المراقبة

- `https://نطاقك.com/up` يعيد 200 إن كانت المنصة تعمل (يصلح لخدمات المراقبة مثل UptimeRobot).
- الأخطاء في `storage/logs/laravel-التاريخ.log`.

## ملاحظات

- **إن جعلت المستودع خاصاً**: يحتاج الخادم مفتاحاً للقراءة منه. بحساب `dhakaa` نفّذ `ssh-keygen -t ed25519 -N "" -f ~/.ssh/github`
  وأضف محتوى `~/.ssh/github.pub` في المستودع ← **Settings** ← **Deploy keys** (قراءة فقط)، ثم:
  `printf 'Host github.com\n  IdentityFile ~/.ssh/github\n' >> ~/.ssh/config` و`ssh-keyscan github.com >> ~/.ssh/known_hosts` و
  `git -C /var/www/dhakaa remote set-url origin git@github.com:makkitaqi/dhakaa-courses.git`.

- **Cloudflare أمام النطاق**: إن فعّلت «Proxy» (السحابة البرتقالية) في Cloudflare DNS فأخبرني، لأن المنصة تحتاج حينها لضبط الثقة بالوكيل حتى تتعرف على HTTPS وعنوان الزائر الصحيح.
- **بديل أسهل للإدارة**: خدمات مثل Laravel Forge أو Ploi تنفّذ الخطوات 1 و2 و6 إلى 9 من واجهتها مقابل اشتراك شهري، ويبقى عليك ملف `.env` وخطوة التثبيت الأول.
