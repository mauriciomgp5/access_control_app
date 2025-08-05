<?php

namespace App\Filament\Resources\AccessGroupResource\Pages;

use App\Filament\Resources\AccessGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAccessGroup extends CreateRecord
{
    protected static string $resource = AccessGroupResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Grupo de acesso criado com sucesso!';
    }
}
