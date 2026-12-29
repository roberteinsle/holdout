<?php

namespace App\Modules\Inventory\Filament\Resources\Batches\Pages;

use App\Modules\Inventory\Filament\Actions\ReadPhotosAction;
use App\Modules\Inventory\Filament\Resources\Batches\BatchResource;
use App\Modules\Inventory\Filament\Resources\Products\ProductResource;
use App\Registries\PhotoReading;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateBatch extends CreateRecord
{
    protected static string $resource = BatchResource::class;

    /** Without any product there is nothing to choose: add the product together with its first batch. */
    public function mount(): void
    {
        if (BatchResource::productOptions() === []) {
            Notification::make()
                ->title(__('Add the product first'))
                ->body(__('You enter the packages and their best-before date on the same page.'))
                ->info()
                ->send();

            $this->redirect(ProductResource::getUrl('create', ['stock' => 1]));

            return;
        }

        parent::mount();
    }

    /** Coming from the scanner: ?product=<id> preselects the product (own household only). */
    protected function fillForm(): void
    {
        parent::fillForm();

        $productId = (int) request()->query('product');

        if ($productId > 0 && array_key_exists($productId, BatchResource::productOptions())) {
            $this->data['product_id'] = $productId;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ReadPhotosAction::make(
                __('Take a close, sharp photo of the best-before date.'),
                function (PhotoReading $reading): array {
                    $label = [__('Best before')];

                    if (filled($this->data['best_before'] ?? null)) {
                        return ['filled' => [], 'missing' => []];
                    }
                    if ($reading->bestBefore === null) {
                        return ['filled' => [], 'missing' => $label];
                    }

                    $this->data['best_before'] = $reading->bestBefore;

                    return ['filled' => $label, 'missing' => []];
                },
            ),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label(__('Save batch'));
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->label(__('Save and add another'));
    }
}
