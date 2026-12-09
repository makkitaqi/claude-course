{{-- شهادة إتمام الدورة (mPDF). أنماط بسيطة مضمّنة لأن mPDF يدعم جزءاً من CSS فقط --}}
<html dir="rtl">
<head>
<style>
    @page { background-color: #faf7f2; }
    body { font-family: alexandria; color: #25160e; }
    .frame { border: 0.5mm solid #ead3c2; border-radius: 6mm; background-color: #ffffff; height: 187mm; }
    .inner { padding: 19mm 24mm 0; text-align: center; }
    .accent { height: 1.6mm; background-color: #c2591c; border-radius: 1mm; width: 46mm; margin: 2mm auto 0; }
    .title { font-size: 34pt; font-weight: bold; margin-top: 8mm; }
    .intro { font-size: 14pt; color: #57534e; margin-top: 8mm; }
    .name { font-size: 32pt; font-weight: bold; color: #c2591c; margin-top: 3mm; }
    .body { font-size: 13.5pt; color: #44403c; line-height: 1.8; margin-top: 5mm; }
    .meta { font-size: 9.5pt; color: #78716c; }
    .strong { font-size: 11pt; color: #25160e; font-weight: bold; }
</style>
</head>
<body dir="rtl">
<div class="frame">
    <div class="inner">
        <img src="{{ $logo }}" style="height: 19mm;" />
        <div class="title">{{ $settings['title'] }}</div>
        <div class="accent"></div>
        <div class="intro">{{ $settings['intro'] }}</div>
        <div class="name">{{ $certificate->user->name }}</div>
        <div class="body">{{ $body }}</div>
    </div>

    <table width="100%" style="margin-top: 22mm; padding: 0 24mm;" cellspacing="0">
        <tr>
            <td width="34%" style="text-align: right; vertical-align: bottom;">
                <div class="meta">تاريخ الإصدار</div>
                <div class="strong">{{ $certificate->issued_at->translatedFormat('j F Y') }}</div>
            </td>
            <td width="32%" style="text-align: center; vertical-align: bottom;">
                @if (filled($settings['signer_name']))
                    <div class="strong">{{ $settings['signer_name'] }}</div>
                @endif
                <div class="meta">{{ $settings['signer_title'] }}</div>
            </td>
            <td width="34%" style="text-align: left; vertical-align: bottom;">
                <barcode code="{{ $certificate->verifyUrl() }}" type="QR" size="0.62" error="M" disableborder="1" />
                <div class="meta" dir="ltr">{{ $certificate->serial }}</div>
                <div class="meta">امسح الرمز للتحقق من الشهادة</div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
