<?php

namespace App\Modules\Inventory\Filament\Resources\Products\Pages;

use App\Modules\Inventory\Filament\Resources\Products\ProductResource;
use App\Modules\Inventory\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Batches and history go with the product, so say so.
            DeleteAction::make()
                ->modalHeading(fn (Product $record): string => __('Delete :product?', ['product' => $record->name]))
                ->modalDescription(function (Product $record): string {
                    $packages = (int) $record->batches()->sum('quantity');

                    return $packages > 0
                        ? trans_choice(':count package in stock and the product\'s history are deleted, too.|:count packages in stock and the product\'s history are deleted, too.', $packages)
                        : __('The product\'s history is deleted, too.');
                })
                ->modalSubmitActionLabel(__('Delete product')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
