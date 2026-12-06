<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Plain-language editor for the university's contact details. These values feed
 * the Contact page, the site footer and the Admissions Office card, so one
 * change here updates them everywhere. Stored as SiteSetting rows under the
 * "contact" group.
 */
class ContactSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.contact-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?string $navigationLabel = 'Contact & Site Info';

    protected static ?string $title = 'Contact & Site Information';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages & Info';

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed> */
    public array $data = [];

    /**
     * Contact-group setting keys, with the defaults the site itself falls back
     * to. Taken from the model rather than written again here: this list had
     * its own address and its own office hours, so the form pre-filled one
     * thing while the pages showed another.
     *
     * @return array<string, string>
     */
    protected static function keys(): array
    {
        return SiteSetting::DEFAULTS['contact'] + ['map_embed' => ''];
    }

    /** Site-wide text keys (top bar, footer) — stored under "site". */
    protected const SITE_KEYS = [
        'topbar_text' => 'Govt. Approved & UGC Recognized',
        'footer_about' => 'A private university committed to quality education, research and the formation of skilled, ethical graduates for Bangladesh and beyond.',
    ];

    /** Default footer link columns (used until edited). */
    protected const DEFAULT_EXPLORE = [
        ['label' => 'About NPIUB', 'url' => '/about'],
        ['label' => 'Academics', 'url' => '/academics'],
        ['label' => 'Admissions', 'url' => '/admissions'],
        ['label' => 'Research', 'url' => '/research'],
        ['label' => 'Notices', 'url' => '/notices'],
    ];

    protected const DEFAULT_OFFICES = [
        ['label' => 'Vice-Chancellor', 'url' => '/office-vice-chancellor'],
        ['label' => 'Registrar', 'url' => '/office-registrar'],
        ['label' => 'Controller of Exams', 'url' => '/office-controller'],
        ['label' => 'Admission Office', 'url' => '/office-admission'],
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('manage_settings');
    }

    public function mount(): void
    {
        $state = [];

        foreach (self::keys() as $key => $default) {
            $state[$key] = SiteSetting::get('contact', $key, $default);
        }

        foreach (self::SITE_KEYS as $key => $default) {
            $state[$key] = SiteSetting::get('site', $key, $default);
        }

        $explore = SiteSetting::get('site', 'footer_explore');
        $offices = SiteSetting::get('site', 'footer_offices');
        $state['footer_explore'] = filled($explore) ? json_decode($explore, true) : self::DEFAULT_EXPLORE;
        $state['footer_offices'] = filled($offices) ? json_decode($offices, true) : self::DEFAULT_OFFICES;

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contact details')
                    ->description('Shown on the Contact page, in the footer and on the Admissions Office card.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('phone')
                            ->label('Phone')
                            ->tel()
                            ->helperText('e.g. 01969-992015'),
                        TextInput::make('phone_alt')
                            ->label('Second phone')
                            ->tel()
                            // Was printed straight into the footer template, so
                            // changing the number here left the old one showing
                            // on every page of the site.
                            ->helperText('Optional. Shown under the first number in the footer.'),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->helperText('e.g. info@npiub.edu.bd'),
                        TextInput::make('hours')
                            ->label('Office hours')
                            ->helperText('e.g. Saturday – Thursday, 9 AM – 5 PM')
                            ->columnSpanFull(),
                        Textarea::make('address')
                            ->label('Address')
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('Shown on the Contact page, in the footer and on the Admissions Office card.'),
                    ]),

                Section::make('Location map')
                    ->description('Optional — the map shown on the Contact page.')
                    ->schema([
                        Textarea::make('map_embed')
                            ->label('Google Maps embed code')
                            ->rows(4)
                            ->helperText('On Google Maps: Share → Embed a map → Copy HTML, and paste it here. Leave blank to hide the map.'),
                    ]),

                Section::make('Site-wide text')
                    ->description('Text that appears on every page — the top bar and the footer.')
                    ->schema([
                        TextInput::make('topbar_text')
                            ->label('Top bar line')
                            ->helperText('The small line at the very top left, e.g. Govt. Approved & UGC Recognized. Keep it short — it shares the bar with the links on the right.'),
                        Textarea::make('footer_about')
                            ->label('Footer “about” text')
                            ->rows(2)
                            ->helperText('The short paragraph under the logo in the footer.'),
                    ]),

                Section::make('Footer links')
                    ->description('The two link columns in the footer. Drag to reorder; leave a column empty to keep the defaults.')
                    ->columns(2)
                    ->schema([
                        Repeater::make('footer_explore')
                            ->label('“Explore” column')
                            ->helperText('The first list of links in the website footer. Drag the handles to reorder.')
                            ->schema([
                                TextInput::make('label')->required()->placeholder('e.g. Academics'),
                                TextInput::make('url')->required()->placeholder('e.g. /academics'),
                            ])
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? 'New link')
                            ->collapsed()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add link')
                            ->defaultItems(0),
                        Repeater::make('footer_offices')
                            ->label('“Offices” column')
                            ->schema([
                                TextInput::make('label')->required()->placeholder('e.g. Registrar'),
                                TextInput::make('url')->required()->placeholder('e.g. /office-registrar'),
                            ])
                            ->itemLabel(fn (array $state): ?string => $state['label'] ?? 'New link')
                            ->collapsed()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add link')
                            ->defaultItems(0),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (self::keys() as $key => $default) {
            SiteSetting::updateOrCreate(
                ['group' => 'contact', 'key' => $key],
                ['value' => $state[$key] ?? null, 'type' => 'text'],
            );
        }

        foreach (self::SITE_KEYS as $key => $default) {
            SiteSetting::updateOrCreate(
                ['group' => 'site', 'key' => $key],
                ['value' => $state[$key] ?? null, 'type' => 'text'],
            );
        }

        foreach (['footer_explore', 'footer_offices'] as $key) {
            $rows = collect($state[$key] ?? [])
                ->filter(fn ($r) => filled($r['label'] ?? null) && filled($r['url'] ?? null))
                ->map(fn ($r) => ['label' => $r['label'], 'url' => $r['url']])
                ->values()->all();

            SiteSetting::updateOrCreate(
                ['group' => 'site', 'key' => $key],
                ['value' => json_encode($rows), 'type' => 'json'],
            );
        }

        Notification::make()
            ->success()
            ->title('Contact information saved')
            ->send();
    }
}
