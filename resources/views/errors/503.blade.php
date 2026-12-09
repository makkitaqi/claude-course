{{--
    صفحة الصيانة: تظهر أثناء النشر (deploy.sh يرسمها مسبقاً بـ artisan down --render)، وأثناءه تُستبدل ملفات الواجهة،
    لذا هي مستقلة بأنماطها ولا تعتمد على ملفات Vite ولا على خط المنصة.
--}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>نحدّث المنصة · {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #faf7f2;
            color: #1c1410;
            font-family: system-ui, "Segoe UI", Tahoma, "Noto Sans Arabic", sans-serif;
            font-size: 16px;
            line-height: 1.6;
        }
        main {
            width: 100%;
            max-width: 440px;
            padding: 40px 32px;
            border: 1px solid #e7e0d6;
            border-radius: 16px;
            background: #fff;
            text-align: center;
        }
        .logo { display: block; width: 168px; height: auto; margin: 0 auto 32px; color: #1c1410; }
        h1 { margin: 0 0 8px; font-size: 22px; font-weight: 600; line-height: 1.3; }
        p { margin: 0; color: #57534e; text-wrap: pretty; }
        .meta { margin-top: 24px; padding-top: 16px; border-top: 1px solid #f0ebe3; font-size: 14px; color: #78716c; }
    </style>
</head>
<body>
    <main>
        <x-brand-logo variant="lockup" class="logo" label="ذكاء" />
        <h1>نحدّث المنصة الآن</h1>
        <p>نضيف تحسينات جديدة، ويستغرق ذلك عادةً دقيقة أو دقيقتين.</p>
        <p class="meta">ستُفتح الصفحة من جديد تلقائياً عند انتهاء التحديث.</p>
    </main>
</body>
</html>
