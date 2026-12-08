<?php

namespace App\Providers\Filament;

use App\Filament\Support\InitialsAvatarProvider;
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
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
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
            ->brandLogoHeight('2rem')
            ->favicon(fn (): string => asset('favicon.svg'))
            // الخط نفسه المستخدم في الموقع، من ملفات المشروع بدلاً من خدمة خطوط خارجية
            ->font(
                'IBM Plex Sans Arabic',
                url: fn (): string => Vite::asset('resources/css/fonts.css'),
                provider: LocalFontProvider::class,
            )
            ->colors([
                'primary' => self::brandPalette(),
                'gray' => Color::Slate,
            ])
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                'المحتوى',
            ])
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
            ]);
    }

    /**
     * لون المنصة (teal-700 في الموقع) بدرجات Filament. يختار Filament لون الزر من الدرجتين 600 و500،
     * ولا يكتب عليه بالأبيض إلا إن بلغ التباين 4.5:1، وإلا جعل الزر فاتحاً بنص داكن.
     * لذا 600 هنا تساوي teal-700 و500 أغمق من teal-600 الأصلية.
     *
     * @return array<int, string>
     */
    private static function brandPalette(): array
    {
        return array_replace(Color::Teal, [
            400 => Color::Teal[500],
            // درجة التمرير على الأزرار: أفتح قليلاً من 600 وتبقى بتباين AA مع النص الأبيض
            500 => 'oklch(0.54 0.102 185.5)',
            600 => Color::Teal[700],
            700 => Color::Teal[800],
            800 => Color::Teal[900],
            900 => Color::Teal[950],
            950 => 'oklch(0.22 0.04 192.5)',
        ]);
    }
}
