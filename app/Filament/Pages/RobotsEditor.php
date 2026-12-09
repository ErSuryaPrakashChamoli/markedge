<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Seo\RobotsBuilder;
use App\Seo\RobotsTxt;
use App\Services\Cms\Settings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * robots.txt editor (architecture §25.5). The website serves the file saved here, or the built-in default
 * while none is saved. A file that closes the whole site to search engines needs a confirmation to save.
 */
class RobotsEditor extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'SEO';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Robots.txt';

    protected static ?string $title = 'Robots.txt';

    protected static ?string $slug = 'robots-txt';

    protected string $view = 'filament.pages.robots-editor';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Gate::allows('seo.view_any');
    }

    public function mount(): void
    {
        $this->fillWithServedFile();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make('A robots.txt file on the server is sent instead of this one')
                ->description(fn (): string => 'The web server sends this file itself, so changes saved here never reach the website. Delete it from the server: '.implode(', ', $this->robots()->staticFiles()))
                ->danger()
                ->visible(fn (): bool => $this->robots()->staticFiles() !== []),
            Callout::make('Search engines are blocked on this environment')
                ->description('MARKEDGE_INDEXABLE is off here, so /robots.txt answers "Disallow: /" whatever is saved below. The file saved here is served on the live site, where the setting is on.')
                ->warning()
                ->visible(fn (): bool => ! config('markedge.seo.indexable')),
            Section::make('robots.txt')
                ->description(fn (): string => $this->robots()->customFile() === null
                    ? 'The website serves the built-in file: private admin routes blocked, everything else open, sitemap linked. Edit it and save to serve your own version.'
                    : 'The website serves the file saved here. "Restore default" goes back to the built-in file.')
                ->schema([
                    Textarea::make('content')
                        ->hiddenLabel()
                        ->validationAttribute('robots.txt')
                        ->required()
                        ->rows(20)
                        ->maxLength(RobotsTxt::MAX_LENGTH)
                        ->extraInputAttributes(['class' => 'font-mono', 'spellcheck' => 'false'])
                        ->disabled(fn (): bool => ! Gate::allows('seo.update'))
                        ->live(onBlur: true)
                        ->helperText('One rule per line, e.g. "Disallow: /private". Lines starting with # are comments. Paths start with "/"; a Sitemap line needs the full address. Search engines usually pick up a change within a day.')
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            $problems = RobotsTxt::problems((string) $value);

                            if ($problems !== []) {
                                $fail(implode(' ', array_slice($problems, 0, 3)));
                            }
                        })
                        ->dehydrateStateUsing(fn (?string $state): string => RobotsTxt::normalize($state)),
                    Checkbox::make('confirm_blocks_search_engines')
                        ->label('I understand this file stops search engines from crawling the whole website, which takes it out of search results.')
                        ->accepted()
                        ->validationMessages(['accepted' => 'This file blocks the whole website. Tick the box to confirm, or change the rules.'])
                        ->visible(fn (Get $get): bool => RobotsTxt::blocksSearchEngines((string) $get('content'))),
                ]),
        ])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(Gate::allows('seo.update'), 403);

        $content = $this->form->getState()['content'];

        $this->store($content === $this->robots()->defaultFile() ? null : $content);

        Notification::make()->title('robots.txt saved.')->success()->send();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')
                ->label('Open robots.txt')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('robots'))
                ->openUrlInNewTab(),
            Action::make('restoreDefault')
                ->label('Restore default')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('The saved file is removed and the website serves the built-in robots.txt again.')
                ->visible(fn (): bool => Gate::allows('seo.update') && $this->robots()->customFile() !== null)
                ->action(function (): void {
                    abort_unless(Gate::allows('seo.update'), 403);

                    $this->store(null);

                    Notification::make()->title('Default robots.txt restored.')->success()->send();
                }),
            Action::make('save')
                ->label('Save robots.txt')
                ->action('save')
                ->visible(fn (): bool => Gate::allows('seo.update')),
        ];
    }

    /**
     * Saves the file through the model, so the change is logged and every cached copy is refreshed. Null
     * goes back to the default.
     */
    protected function store(?string $content): void
    {
        Setting::query()->updateOrCreate(['key' => RobotsBuilder::SETTING_KEY], [
            'group' => 'seo',
            'type' => 'textarea',
            'value' => $content,
        ]);

        app(Settings::class)->forget();

        $this->fillWithServedFile();
    }

    protected function fillWithServedFile(): void
    {
        $this->form->fill(['content' => $this->robots()->customFile() ?? $this->robots()->defaultFile()]);
    }

    protected function robots(): RobotsBuilder
    {
        return app(RobotsBuilder::class);
    }
}
