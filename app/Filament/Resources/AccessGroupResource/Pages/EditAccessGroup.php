<?php

namespace App\Filament\Resources\AccessGroupResource\Pages;

use App\Filament\Resources\AccessGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAccessGroup extends EditRecord
{
    protected static string $resource = AccessGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Excluir Grupo de Acesso'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Grupo de acesso atualizado com sucesso!';
    }
}
