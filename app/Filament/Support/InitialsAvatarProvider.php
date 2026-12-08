<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * صورة رمزية محلية بالحرف الأول من الاسم، بدلاً من خدمة ui-avatars.com الخارجية
 * التي ترسل أسماء المديرين إلى طرف ثالث.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $name = trim((string) Filament::getNameForDefaultAvatar($record));
        $letter = preg_replace('/^[^\p{L}\p{N}]+/u', '', $name);
        $initial = htmlspecialchars(mb_substr((string) $letter, 0, 1) ?: '؟', ENT_XML1);

        $svg = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
                <rect width="64" height="64" fill="#0f766e"/>
                <text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="#ffffff" font-family="system-ui, sans-serif" font-size="30" font-weight="500">{$initial}</text>
            </svg>
            SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
