<?php

namespace App\Modules\Inventory\Filament\Actions;

use App\Modules\Inventory\Support\PackagePhoto;
use App\Registries\PhotoReader;
use App\Registries\PhotoReaderRegistry;
use App\Registries\PhotoReading;
use App\Registries\PhotoReadingFailed;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * "Fill in from photos" above a form: reads the photos with the person's own AI
 * account (PhotoReaderRegistry). Without one it leads to the page that connects
 * it. Only fills in; saving stays with the person.
 */
class ReadPhotosAction
{
    /** Large enough to read a printed date. */
    private const READING_EDGE = 1600;

    private const MAX_PHOTOS = 3;

    /**
     * $fill gets the reading and the photos (JPEG data, same order as the reading counts them), fills
     * the form and returns the labels of what it filled and what was not readable.
     *
     * @param  Closure(PhotoReading, list<string>): array{filled: list<string>, missing: list<string>}  $fill
     */
    public static function make(string $photoHint, Closure $fill): Action
    {
        return Action::make('readPhotos')
            ->label(__('Fill in from photos'))
            ->icon(Heroicon::OutlinedCamera)
            ->color('gray')
            ->visible(fn (): bool => self::reader() !== null)
            ->url(fn (): ?string => self::reader()?->isReadyFor(auth()->user()) ? null : self::reader()?->setupUrl())
            ->modalHeading(__('Fill in from photos'))
            ->modalDescription($photoHint)
            ->modalSubmitActionLabel(__('Read photos'))
            ->modalContentFooter(fn (): View => view('inventory::reading-photos'))
            ->schema([
                FileUpload::make('photos')
                    ->label(__('Photos'))
                    ->helperText(fn (): string => __('They are sent to :service to be read. Up to :count photos; photograph only the package.', ['service' => self::reader()?->service(), 'count' => self::MAX_PHOTOS]))
                    ->image()
                    ->multiple()
                    ->maxFiles(self::MAX_PHOTOS)
                    ->required()
                    ->storeFiles(false)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    // Scaled down on the phone before upload.
                    ->imageResizeMode('contain')
                    ->imageResizeTargetWidth((string) self::READING_EDGE)
                    ->imageResizeTargetHeight((string) self::READING_EDGE)
                    ->imageResizeUpscale(false),
            ])
            ->action(function (array $data, Action $action) use ($fill): void {
                /** @var list<TemporaryUploadedFile> $files */
                $files = array_values(array_filter((array) $data['photos'], fn (mixed $file): bool => $file instanceof TemporaryUploadedFile));
                $jpegs = array_values(array_filter(array_map(fn (TemporaryUploadedFile $file): ?string => PackagePhoto::jpeg((string) $file->get(), self::READING_EDGE), $files)));

                try {
                    $reader = self::reader();

                    if ($jpegs === [] || $reader === null) {
                        throw new PhotoReadingFailed(__('The photos could not be opened. Please take new ones.'));
                    }

                    $reading = $reader->read(auth()->user(), $jpegs);
                } catch (PhotoReadingFailed $exception) {
                    // The dialog stays open with the photos, for another try.
                    Notification::make()->title(__('Nothing was filled in.'))->body($exception->getMessage())->danger()->send();
                    $action->halt();
                }

                foreach ($files as $file) {
                    $file->delete();
                }

                self::report($fill($reading, $jpegs));
            });
    }

    /** @param array{filled: list<string>, missing: list<string>} $result */
    private static function report(array $result): void
    {
        $lines = [];

        if ($result['filled'] !== []) {
            $lines[] = __('Filled in: :fields.', ['fields' => implode(', ', $result['filled'])]);
        }
        if ($result['missing'] !== []) {
            $lines[] = __('Not readable: :fields.', ['fields' => implode(', ', $result['missing'])]);
        }
        $lines[] = $result['filled'] === []
            ? __('What you had already entered stays as it is.')
            : __('AI makes mistakes: compare everything with the package, above all the date.');

        $notification = Notification::make()
            ->title($result['filled'] === [] ? __('Nothing was filled in.') : __('Please check the details'))
            ->body(implode(' ', $lines))
            ->persistent();

        ($result['filled'] === [] ? $notification->warning() : $notification->success())->send();
    }

    private static function reader(): ?PhotoReader
    {
        return app(PhotoReaderRegistry::class)->reader();
    }
}
