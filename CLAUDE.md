# منصة دورات الذكاء الاصطناعي

منصة Laravel 13 لتقديم دورة «العمل مع Claude» مدفوعة عن بعد. المواصفات الكاملة في وثيقة
«مواصفات منصة دورات الذكاء الاصطناعي» (Claude Doc)، والتنفيذ على مراحل لا تبدأ إحداها قبل موافقة المالك.

## الحالة

- المرحلة 1 (الأساس): منجزة. المصادقة، ونموذج البيانات كاملاً، ولوحة Filament للمحتوى، وSeeder المنهج.
- المرحلة 2 (المشغّل والحماية): لم تبدأ. تنتظر اختيار مزوّد البث.

## التقنيات

PHP 8.3، Laravel 13، Fortify (مصادقة الطلاب)، Filament 5 (لوحة الإدارة على /admin)،
spatie/laravel-permission (الأدوار admin وstudent على حارس web)، Pest 4، Tailwind 4، Vite.
SQLite محلياً وفي الاختبارات، MySQL في الإنتاج.

## قرارات يجب الحفاظ عليها

- الواجهة عربية فقط وRTL. النصوص المعروضة بالعربية، وأسماء الجداول والحقول والكود بالإنجليزية.
- لوحة الإدارة على حارس مستقل `admin` والتحقق الثنائي فيها إلزامي. لا تجعلها تقبل جلسة حارس `web`.
- عند استعلام الأدوار داخل اللوحة مرّر الحارس صراحة: `User::role('student', 'web')`.
- الجوال سعودي فقط ويُحفظ بصيغة `+9665XXXXXXXX` عبر `App\Support\SaudiPhone::normalize`.
- جدول `entitlements` وحده يحدد ما يحق للطالب مشاهدته. لا يُخزَّن أي رابط عام للفيديو.
- المحتوى (courses, levels, modules, lessons, videos, exercises) بحذف ناعم.
- الترتيب عبر `position` و`HasPosition` (العنصر الجديد يُضاف في آخر أبيه).
- لا أسرار في الشيفرة: كل المفاتيح في `.env`.

## التصميم

- الرموز في `resources/css/app.css`: لون واحد للتفاعل (`brand` = teal-700) ورماديات slate، ومقاسات النص
  `text-meta` (12) و`text-secondary` (14) و`text-body` (16) ثم `lead` و`subheading` و`heading` و`title` و`display`.
- ثلاثة أوزان فقط: 400 و500 و600. لا `font-bold` ولا `tracking-tight` على النص العربي.
- الأسطح بحد 1px (`border-slate-200`) قبل أي ظل، والظل خفيف جداً إن وُجد.
- الأزرار عبر `<x-ui.button>` والحقول عبر `<x-form.input>`. الأرقام اللاتينية داخل جملة عربية تُعزل بـ `<bdi dir="ltr">`.
- لوحة Filament لا تحمل أصناف Tailwind الخاصة بالموقع: استخدم أنماطاً مضمّنة في `resources/views/filament/`.
- لون اللوحة مُزاح درجة (600 = teal-700) حتى يكتب Filament بالأبيض على الأزرار. لا تستبدله بـ `Color::Teal`.
- لا خدمات خارجية للخطوط أو الصور الرمزية.

## أوامر

```sh
composer install && npm install && npm run build
php artisan migrate --seed
php artisan test            # أو ./vendor/bin/pest
./vendor/bin/pint           # تنسيق الكود قبل كل commit
```
