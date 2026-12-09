<?php

namespace App\Filament\Resources\Certificates\Pages;

use App\Filament\Pages\CertificateSettings;
use App\Filament\Resources\Certificates\CertificateResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCertificates extends ListRecords
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label('نص الشهادة')
                ->icon(Heroicon::PencilSquare)
                ->url(CertificateSettings::getUrl()),
        ];
    }
}
