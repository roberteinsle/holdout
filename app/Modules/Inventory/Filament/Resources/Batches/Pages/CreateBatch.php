<?php

namespace App\Modules\Inventory\Filament\Resources\Batches\Pages;

use App\Modules\Inventory\Filament\Resources\Batches\BatchResource;
use App\Modules\Inventory\Filament\Resources\Products\ProductResource;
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
