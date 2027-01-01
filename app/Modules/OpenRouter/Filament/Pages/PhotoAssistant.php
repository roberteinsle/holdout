<?php

namespace App\Modules\OpenRouter\Filament\Pages;

use App\Filament\Pages\Profile;
use App\Modules\OpenRouter\Models\OpenRouterConnection;
use App\Modules\OpenRouter\OpenRouterClient;
use App\Modules\OpenRouter\OpenRouterUnavailable;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * A person connects their own OpenRouter account: key and model. Reached from
 * the profile page and from the form that reads photos, not from the menu.
 */
class PhotoAssistant extends Page
{
    use HasUnsavedDataChangesAlert;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'photo-assistant';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function getTitle(): string
    {
        return __('Fill in from photos');
    }

    public function mount(): void
    {
        $this->form->fill(['api_key' => null, 'model' => $this->connection()?->model, 'consent' => false]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('Your OpenRouter account'))
                    ->description(__('Take photos of a package, and an AI model fills in name, size, category and best-before date. Holdout uses your own OpenRouter account for it. You pay OpenRouter directly; with a small model that is about a cent or less per product.'))
                    ->schema([
                        TextInput::make('api_key')
                            ->label(__('API key'))
                            ->helperText(__('Create one at openrouter.ai under "Keys", best with a small spending limit. It is stored encrypted and never shown again.'))
                            ->placeholder(fn (): string => $this->keyHint() ?? 'sk-or-…')
                            ->password()
                            ->autocomplete('off')
                            ->required(fn (): bool => $this->connection() === null)
                            ->maxLength(255)
                            ->regex('/^sk-or-[A-Za-z0-9_-]+$/')
                            ->validationMessages(['regex' => __('This is not an OpenRouter key. It starts with "sk-or-".')]),
                        Select::make('model')
                            ->label(__('AI model'))
                            ->helperText(__('Small, inexpensive models are usually enough. The list only has models that read photos and are offered without storing them. Prices are estimates for two photos.'))
                            ->options(fn (): array => $this->modelOptions())
                            ->searchable()
                            ->required()
                            ->in(fn (): array => array_keys($this->modelOptions())),
                        Checkbox::make('consent')
                            ->label(__('I agree that the photos I take for this are sent to OpenRouter (USA) and the provider of the chosen model.'))
                            ->helperText(__('Only the photos and the question are sent, not your name or your supply. Photograph only the package. Removing the key ends this.'))
                            ->visible(fn (): bool => $this->connection() === null)
                            ->accepted(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('Save'))->submit('save'),
                        $this->removeAction(),
                    ]),
                ]),
            Text::make(__('Without a key everything works as before: scan the barcode or type the details.')),
        ]);
    }

    public function save(OpenRouterClient $client): void
    {
        $data = $this->form->getState();
        $connection = $this->connection();
        $values = ['model' => $data['model']];

        if (filled($data['api_key'] ?? null)) {
            $this->checkKey($client, $data['api_key']);
            $values['api_key'] = $data['api_key'];
        }

        if ($connection === null) {
            $values['consented_at'] = now();
        }

        OpenRouterConnection::query()->updateOrCreate(['user_id' => auth()->id()], $values);

        Notification::make()
            ->title(__('Saved.'))
            ->body(__('You find "Fill in from photos" when you add a product or a batch.'))
            ->success()
            ->send();

        $this->redirect(Profile::getUrl());
    }

    public function removeAction(): Action
    {
        return Action::make('remove')
            ->label(__('Remove key'))
            ->color('danger')
            ->outlined()
            ->visible(fn (): bool => $this->connection() !== null)
            ->requiresConfirmation()
            ->modalHeading(__('Remove key?'))
            ->modalDescription(__('Holdout deletes the key and sends no more photos. To make the key itself invalid, delete it at openrouter.ai, too.'))
            ->action(function (): void {
                $this->connection()?->delete();
                Notification::make()->title(__('Key removed.'))->success()->send();
                $this->redirect(Profile::getUrl());
            });
    }

    /** A wrong key is noticed here and not only at the first photo. */
    private function checkKey(OpenRouterClient $client, string $key): void
    {
        $error = null;

        if (! RateLimiter::attempt('openrouter:key:'.auth()->id(), 10, fn (): bool => true, 600)) {
            $error = __('Too many attempts. Please wait a few minutes.');
        } else {
            try {
                $error = $client->acceptsKey($key) ? null : __('OpenRouter does not accept this key. Copy it again; keys that manage an account cannot be used.');
            } catch (OpenRouterUnavailable) {
                $error = __('OpenRouter cannot be reached right now, so the key could not be checked. Please try again later.');
            }
        }

        if ($error !== null) {
            throw ValidationException::withMessages(['data.api_key' => $error]);
        }
    }

    /** @return array<string, string> model id => "Name · about $0.01"; at least the saved one when OpenRouter is not reachable */
    private function modelOptions(): array
    {
        $current = $this->connection()?->model;

        try {
            $models = app(OpenRouterClient::class)->models();
        } catch (OpenRouterUnavailable) {
            return $current === null ? [] : [$current => $current];
        }

        $options = array_map(fn (array $model): string => $model['name'].' · '.match (true) {
            $model['cost'] <= 0.0 => __('free'),
            $model['cost'] < 0.01 => __('less than 1 US cent'),
            default => __('about :count US cents', ['count' => (int) ceil($model['cost'] * 100)]),
        }, $models);

        return $current === null || isset($options[$current]) ? $options : [$current => $current] + $options;
    }

    /** e.g. "•••• 6ed1", so a person recognises which key is stored. */
    private function keyHint(): ?string
    {
        $connection = $this->connection();

        return $connection === null ? null : '•••• '.substr($connection->api_key, -4);
    }

    private function connection(): ?OpenRouterConnection
    {
        return OpenRouterConnection::of(auth()->user());
    }
}
