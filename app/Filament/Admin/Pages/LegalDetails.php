<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Support\AdminLog;
use App\Support\Operator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Everything the legal notice, the terms of use and the privacy policy need to know about the operator. */
class LegalDetails extends Page
{
    use HasUnsavedDataChangesAlert;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'legal';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('Legal');
    }

    public function getTitle(): string
    {
        return __('Legal notice, terms of use and privacy policy');
    }

    public function getSubheading(): string
    {
        return __('The standard texts are templates, not legal advice.');
    }

    public function mount(): void
    {
        $this->form->fill([
            ...Operator::all(),
            'address' => implode("\n", Operator::addressLines()),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('Operator'))
                    ->description(__('Shown in the legal notice, in the terms of use and as the controller in the privacy policy.'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label(__('Name or organisation'))->required()->maxLength(200),
                        TextInput::make('email')->label(__('Email'))->email()->required()->maxLength(255),
                        Textarea::make('address')->label(__('Postal address'))->required()->rows(3)->maxLength(500),
                        TextInput::make('phone')->label(__('Phone (optional)'))->maxLength(50),
                    ]),
                Section::make(__('Providers'))
                    ->description(__('Company name and address, so that people know who receives their data.'))
                    ->columns(2)
                    ->schema([
                        Textarea::make('hosting')->label(__('Hosting'))->required()->rows(3)->maxLength(500),
                        Textarea::make('mail_provider')->label(__('Sending emails'))->required()->rows(3)->maxLength(500),
                        Toggle::make('cloudflare')
                            ->label(__('The domain uses the Cloudflare proxy'))
                            ->helperText(__('Adds Cloudflare to the privacy policy.')),
                        TextInput::make('backup_days')
                            ->label(__('Retention of database backups'))
                            ->helperText(__('Must match your backup settings.'))
                            ->integer()->required()->minValue(1)->maxValue(3650)
                            ->suffix(__('days')),
                    ]),
                Section::make(__('Landing page'))
                    ->schema([
                        TextInput::make('server_guide_url')
                            ->label(__('Guide for setting up a server (optional)'))
                            ->helperText(__('A web address, shown on the landing page under "Host it yourself".'))
                            ->rule('url:https')->maxLength(255),
                    ]),
                $this->ownText('notice', __('Your own text in the legal notice')),
                $this->ownText('terms', __('Your own text in the terms of use')),
                $this->ownText('privacy', __('Your own text in the privacy policy')),
            ]);
    }

    private function ownText(string $page, string $heading): Section
    {
        $editor = fn (string $name, string $label): MarkdownEditor => MarkdownEditor::make("{$page}_{$name}")
            ->label($label)
            ->toolbarButtons([['bold', 'link'], ['heading', 'bulletList'], ['undo', 'redo']])
            ->maxLength(10000);

        return Section::make($heading)
            ->description(__('Optional. German readers see the German text, everyone else the English one. If only one of them is filled in, everyone sees that one.'))
            ->collapsed(fn (): bool => collect(['intro_de', 'intro_en', 'extra_de', 'extra_en'])
                ->every(fn (string $name): bool => Operator::get("{$page}_{$name}") === null))
            ->columns(2)
            ->schema([
                $editor('intro_de', __('Before the standard text (German)')),
                $editor('intro_en', __('Before the standard text (English)')),
                $editor('extra_de', __('After the standard text (German)')),
                $editor('extra_en', __('After the standard text (English)')),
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
                        Action::make('save')
                            ->label(__('Save'))
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        $view = fn (string $name, string $label): Action => Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->visible(fn (): bool => Operator::isComplete())
            ->url(fn (): string => route("legal.{$name}"), shouldOpenInNewTab: true);

        return [$view('notice', __('Legal notice')), $view('terms', __('Terms of use')), $view('privacy', __('Privacy policy'))];
    }

    public function save(): void
    {
        Operator::save($this->form->getState());
        AdminLog::write('legal details changed');

        $this->rememberData();
        Notification::make()->title(__('Saved.'))->success()->send();
    }
}
