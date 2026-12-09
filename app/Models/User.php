<?php

namespace App\Models;

use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'password', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STUDENT = 'student';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
        ];
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /**
     * الطلاب فقط (دور student على حارس web). لا يرمي استثناءً إن لم يُنشأ الدور بعد،
     * ويصلح داخل لوحة الإدارة التي تعمل على حارس admin.
     */
    public function scopeStudents(Builder $query): Builder
    {
        return $query->whereHas('roles', fn (Builder $roles) => $roles
            ->where('name', self::ROLE_STUDENT)
            ->where('guard_name', 'web'));
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->isAdmin() && $this->isActive();
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class);
    }

    /**
     * المستويات التي يحق للطالب مشاهدتها الآن (اشتراكات غير منتهية).
     *
     * @return Collection<int, int>
     */
    public function entitledLevelIds(): Collection
    {
        return $this->entitlements()->active()->pluck('level_id');
    }

    /**
     * الطالب يشاهد الدرس إن كان تعريفياً مجانياً أو كان مشتركاً في مستواه.
     */
    public function canWatch(Lesson $lesson, ?Collection $entitledLevelIds = null): bool
    {
        return $lesson->is_free_preview
            || ($entitledLevelIds ?? $this->entitledLevelIds())->contains($lesson->module->level_id);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function deviceSessions(): HasMany
    {
        return $this->hasMany(DeviceSession::class);
    }

    public function videoAccessLogs(): HasMany
    {
        return $this->hasMany(VideoAccessLog::class);
    }
}
