# ذكاء (DHAKAA)

منصة «ذكاء»: منصة Laravel 13 لتقديم دورة «العمل مع Claude» مدفوعة عن بعد. المواصفات الكاملة في وثيقة
«مواصفات منصة دورات الذكاء الاصطناعي» (Claude Doc)، والتنفيذ على مراحل لا تبدأ إحداها قبل موافقة المالك.

## الحالة

- المرحلة 1 (الأساس): منجزة. المصادقة، ونموذج البيانات كاملاً، ولوحة Filament للمحتوى، وSeeder المنهج.
- المرحلة 2 (المشغّل): منجزة بصيغة مبسّطة قررها المالك. Cloudflare Stream، ورفع من اللوحة، وصفحة الدرس، وحفظ التقدم.
- المرحلة 3 (الدفع والوصول): لم تبدأ. تنتظر موافقة المالك.

## التقنيات

PHP 8.3، Laravel 13، Fortify (مصادقة الطلاب)، Filament 5 (لوحة الإدارة على /admin)،
spatie/laravel-permission (الأدوار admin وstudent على حارس web)، Pest 4، Tailwind 4، Vite.
SQLite محلياً وفي الاختبارات، MySQL في الإنتاج.

## قرارات يجب الحفاظ عليها

- الواجهة عربية فقط وRTL. النصوص المعروضة بالعربية، وأسماء الجداول والحقول والكود بالإنجليزية.
- لوحة الإدارة على حارس مستقل `admin` والتحقق الثنائي فيها إلزامي. لا تجعلها تقبل جلسة حارس `web`.
- لاستعلام الطلاب استخدم `User::students()` (يحدد الحارس web ولا ينكسر إن لم يوجد الدور). لا تستخدم `User::role('student')` داخل اللوحة لأنها على حارس admin.
- الجوال سعودي فقط ويُحفظ بصيغة `+9665XXXXXXXX` عبر `App\Support\SaudiPhone::normalize`.
- جدول `entitlements` وحده يحدد ما يحق للطالب مشاهدته. لا يُخزَّن أي رابط عام للفيديو، بل معرّفه عند المزوّد فقط.
- الدرس التعريفي مفتوح للجميع، وغيره لمن له اشتراك ساري في مستواه (`User::canWatch` و`LessonPolicy`). فتح المستوى بنسبة الإكمال مؤجل للمرحلة 3.
- الفيديو على Cloudflare Stream عبر `App\Services\CloudflareStream`، والرفع من المتصفح مباشرة بـ tus (طلب البداية وحده يمر بالخادم).
- قرار المالك: حماية الفيديو = مشغّل لا يتيح التنزيل فقط. لا تضف علامة مائية ولا حد أجهزة ولا روابط موقّعة إلا بطلبه.
- كل طلب إلى Cloudflare في الاختبارات يمر عبر `Http::fake` و`fakeStreamConfig()`، مع `Http::preventStrayRequests()`.
- المحتوى (courses, levels, modules, lessons, videos, exercises) بحذف ناعم.
- الترتيب عبر `position` و`HasPosition` (العنصر الجديد يُضاف في آخر أبيه).
- لا أسرار في الشيفرة: كل المفاتيح في `.env`.

## التصميم

- الرموز في `resources/css/app.css`: لون تفاعل واحد برتقالي (`brand`، الأزرار 600 = #c4511c والروابط 700)،
  ورماديات stone، وخلفية `canvas` الكريمية و`canvas-deep` ونص `ink`. ألوان amber وrose وemerald وsky للتمييز فقط
  (مربعات أيقونات المؤشرات)، لا للأزرار.
- الخط Alexandria (حزمة `@fontsource/alexandria` في `resources/css/fonts.css`) في الموقع واللوحة. لا تعد إلى IBM Plex.
- مقاسات النص `text-meta` (12) و`text-secondary` (14) و`text-body` (16) ثم `lead` و`subheading` و`heading` و`title`
  و`display` و`hero`.
- ثلاثة أوزان فقط: 400 و500 و600. لا `font-bold` ولا `tracking-tight` على النص العربي.
- الأسطح بحد 1px قبل أي ظل، والظل خفيف جداً إن وُجد.
- الأزرار عبر `<x-ui.button>` والحقول عبر `<x-form.input>`. الأرقام اللاتينية داخل جملة عربية تُعزل بـ `<bdi dir="ltr">`.
- الحركة: انتقالات الواجهة 150–300ms بمنحنى `--ease-out`. الحلقات الزخرفية (drift وfloat وmarquee وshine وping)
  في الصفحات التسويقية فقط، وكل عنصر يحملها عليه `data-motion="decorative"`. الظهور عند التمرير عبر `data-reveal`،
  والعدّادات عبر `data-count`، وأشرطة التقدم عبر `.progress-fill` مع `--p` (يُراقَب مسار الشريط لا الشريط نفسه لأنه يبدأ بعرض صفر). كل حركة جديدة تحتاج مساراً تحت
  `prefers-reduced-motion: reduce` (الكتلة في آخر app.css وفي `initChatDemo`).
- لوحة Filament لها سمة في `resources/css/filament/admin/theme.css` تبني أصناف Tailwind المستخدمة في
  `resources/views/filament/` و`app/Filament/`. رموز الموقع (`brand` و`canvas`…) غير موجودة فيها: استخدم `primary` و`gray`
  وألوان Tailwind العامة أو قيماً صريحة.
- لوحة اللون في `AdminPanelProvider::brandPalette()` تجعل 600 = #b3441a و500 = #bd4b1b عمداً: Filament يكتب بالأبيض
  على الزر فقط إن بلغ تباين الدرجتين 4.5:1 مع درجة 50. لا تستبدلها بـ `Color::Orange`.
- الشعار عبر `<x-brand-logo variant="lockup|mark|wordmark|tile">` والرابط عبر `<x-logo>`. العلامة هي الخلية العصبية التي اختارها
  المالك بميلانها نفسه، بزوايا داخلية مستديرة بنصف قطر واحد. لا تخترع علامة بديلة ولا تغيّر شكلها أو ميلانها إلا بطلبه.
  الاسم «ذكاء» (من `resources/brand/original-logo.webp`) وتحته DHAKAA بخط Alexandria 600 بعرضه. الاسم `currentColor`
  والبرتقالي ثابت (#c2591c و#d55d1a). لا تكتب اسم المنصة نصاً بجانب الشعار. ملفات الهوية في `resources/brand/`.
- لا خدمات خارجية للخطوط أو الصور الرمزية.

## أوامر

```sh
composer install && npm install && npm run build
php artisan migrate --seed
php artisan test            # أو ./vendor/bin/pest
./vendor/bin/pint           # تنسيق الكود قبل كل commit
```
