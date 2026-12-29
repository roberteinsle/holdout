<?php

namespace App\Modules\Inventory\Filament\Resources\Products\Pages;

use App\Models\Category;
use App\Modules\Inventory\Filament\Actions\ReadPhotosAction;
use App\Modules\Inventory\Filament\Resources\Batches\BatchResource;
use App\Modules\Inventory\Filament\Resources\Products\ProductResource;
use App\Modules\Inventory\Models\Product;
use App\Registries\PhotoReading;
use App\Support\Barcode;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /** The product fields, plus its first batch (packages, best-before date, location). */
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            ...ProductResource::fields(),
            Section::make(__('Put into stock'))
                ->columnSpanFull()
                ->schema([
                    Toggle::make('add_batch')
                        ->label(__('Put into stock right away'))
                        ->helperText(__('Saves the packages and their best-before date together with the product.'))
                        ->live(),
                    Group::make(BatchResource::fields(withProduct: false))
                        ->statePath('batch')
                        ->visible(fn (Get $get): bool => (bool) $get('add_batch')),
                ]),
        ]);
    }

    /**
     * Coming from the scanner: ?barcode=<code> fills the barcode, looks it up
     * and offers to put the packages into stock. ?stock=1 (empty supply) only offers the latter.
     */
    protected function fillForm(): void
    {
        parent::fillForm();

        if (request()->boolean('stock')) {
            $this->data['add_batch'] = true;
        }

        $barcode = Barcode::normalize((string) request()->query('barcode'));

        if ($barcode !== null) {
            $this->data['barcode'] = $barcode;
            $this->data['add_batch'] = true;
            $this->form->callAfterStateUpdated('data.barcode');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ReadPhotosAction::make(
                __('Take the front first, then the size and the best-before date if they are printed elsewhere.'),
                fn (PhotoReading $reading, array $photos): array => $this->fillFromPhotos($reading, $photos),
            ),
        ];
    }

    /**
     * Only empty fields are filled, so nothing typed or looked up is lost.
     *
     * @param  list<string>  $photos
     * @return array{filled: list<string>, missing: list<string>}
     */
    private function fillFromPhotos(PhotoReading $reading, array $photos): array
    {
        $filled = $missing = [];
        $fill = function (string $field, string $label, mixed $value) use (&$filled, &$missing): bool {
            if (filled(data_get($this->data, $field))) {
                return false;
            }
            if ($value === null) {
                $missing[] = $label;

                return false;
            }
            data_set($this->data, $field, $value);
            $filled[] = $label;

            return true;
        };

        $fill('name', __('Name'), $reading->name);
        $fill('brand', __('Brand'), $reading->brand);
        $fill('category_id', __('Category'), $reading->categoryKey === null ? null : Category::query()->where('key', $reading->categoryKey)->value('id'));
        if ($fill('package_value', __('Package size'), $reading->packageValue)) {
            $this->data['package_unit'] = $reading->packageUnit;
        }
        $fill('batch.best_before', __('Best before'), $reading->bestBefore);
        if (filled(data_get($this->data, 'batch.best_before'))) {
            $this->data['add_batch'] = true;
        }
        // Optional, so not worth a mention when it is not in the picture.
        if ($reading->barcode !== null) {
            $fill('barcode', __('Barcode'), $reading->barcode);
        }
        // The upload order says nothing: the photos arrive as they finish uploading.
        $front = $photos[$reading->frontPhoto ?? -1] ?? null;
        if ($front !== null && blank($this->data['image_path'] ?? null) && ($photo = ProductResource::storePhoto($front)) !== null) {
            $this->data['image_path'] = $photo;
            $filled[] = __('Photo');
        }

        return ['filled' => $filled, 'missing' => $missing];
    }

    /** household_id is not mass assignable; set it from the current person. */
    protected function handleRecordCreation(array $data): Model
    {
        $batch = ($data['add_batch'] ?? false) ? ($data['batch'] ?? null) : null;
        unset($data['add_batch'], $data['batch']);

        return DB::transaction(function () use ($data, $batch): Product {
            /** @var Product $product */
            $product = auth()->user()->household->hasMany(Product::class)->create($data);

            if ($batch !== null) {
                $product->batches()->create($batch);
            }

            return $product;
        });
    }

    /** On to the product page with its batches. */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label(__('Save product'));
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->label(__('Save and add another'));
    }
}
