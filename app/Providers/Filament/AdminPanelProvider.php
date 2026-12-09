<?php

namespace App\Providers\Filament;

use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Controllers\Admin\AdminFileController;
use App\Http\Controllers\Admin\StreamUploadController;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            // حارس مستقل: لا يدخل المدير اللوحة إلا من صفحة دخولها (مع التحقق الثنائي)
            ->authGuard('admin')
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            // التحقق الثنائي إلزامي للمدير عبر تطبيق المصادقة (Google Authenticator وأمثاله)
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
            ], isRequired: true)
            ->brandName(fn (): string => config('app.name'))
            ->brandLogo(fn () => view('filament.brand'))
            ->darkModeBrandLogo(fn () => view('filament.brand', ['inverse' => true]))
            ->brandLogoHeight('2.5rem')
            ->favicon(fn (): string => asset('favicon.svg'))
            // الخط نفسه المستخدم في الموقع، من ملفات المشروع بدلاً من خدمة خطوط خارجية
            ->font(
                'Alexandria',
                url: fn (): string => Vite::asset('resources/css/fonts.css'),
                provider: LocalFontProvider::class,
            )
            ->colors([
                'primary' => self::brandPalette(),
                'gray' => Color::Stone,
            ])
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                'المحتوى',
                'الطلاب والمبيعات',
                'المتابعة',
            ])
            // تنبيهات المدير (مثل وصول تسليم جديد للمراجعة)
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            // بداية رفع الفيديو إلى Cloudflare Stream (يكمل المتصفح الرفع مباشرة)
            ->authenticatedRoutes(function (): void {
                Route::post('stream-uploads', StreamUploadController::class)->name('stream-uploads');
                Route::get('submissions/{submission}/file', [AdminFileController::class, 'submission'])->name('submissions.file');
                Route::get('certificates/{certificate}/pdf', [AdminFileController::class, 'certificate'])->name('certificates.pdf');
            })
            // عميل رفع الفيديو المستخدم في حقل «الفيديو» بنموذج الدرس
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render("@vite('resources/js/admin/video-upload.js')"),
            );
    }

    /**
     * لون المنصة البرتقالي بدرجات Filament. يلوّن Filament الأزرار بالدرجة 600 ويغمرها عند التمرير بالدرجة 500،
     * ولا يكتب عليها بالأبيض إلا إن بلغ التباين 4.5:1 مع الدرجة 50، وإلا جعل الزر فاتحاً بنص داكن.
     * لذا 500 و600 هنا أغمق قليلاً من برتقالي الموقع (#c4511c).
     *
     * @return array<int, string>
     */
    private static function brandPalette(): array
    {
        return array_map(Color::convertToOklch(...), [
            50 => '#fff6f0',
            100 => '#ffeadb',
            200 => '#ffd1b5',
            300 => '#fdb085',
            400 => '#f88a52',
            500 => '#bd4b1b',
            600 => '#b3441a',
            700 => '#963916',
            800 => '#7a3016',
            900 => '#642915',
            950 => '#3d140a',
        ]);
    }
}
