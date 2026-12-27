<?php

namespace App\Modules\Equipment\Filament\Resources\Equipment\Pages;

use App\Modules\Equipment\Filament\Resources\Equipment\EquipmentResource;
use App\Modules\Equipment\Models\EquipmentItem;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEquipment extends EditRecord
{
    protected static string $resource = EquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EquipmentResource::checkAction()->record($this->getRecord())
                ->after(fn () => $this->refreshFormData(['available', 'expires_on'])),
            DeleteAction::make()
                ->modalHeading(fn (EquipmentItem $record): string => __('Delete :product?', ['product' => $record->name]))
                ->modalDescription(__('Its check log is deleted, too.'))
                ->modalSubmitActionLabel(__('Delete item')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
