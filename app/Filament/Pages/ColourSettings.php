<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Support\ChromeScheme;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Choosing the colour of the site's chrome — the masthead, the strip above it,
 * the news ticker and the footer.
 *
 * The first version of this page was a list of radio buttons describing
 * colours in sentences, on a page for choosing a colour. Nothing on it was
 * coloured. Somebody had to read four paragraphs, pick one, save, and open the
 * site in another tab to find out what they had done.
 *
 * So the choosing happens in the preview now: each scheme is drawn as the
 * masthead and footer it produces, at a glance, and the one in force is the
 * one outlined. The words are still there, under the picture, for the person
 * who wants to know why.
 *
 * Deliberately only the chrome. The content below it carries the text, and its
 * colours were settled one at a time against the contrast rules; a picker
 * pointed at those is a way to make the site unreadable from a form, on an
 * afternoon when nobody is watching.
 */
class ColourSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.colour-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?string $navigationLabel = 'Colours';

    protected static ?string $title = 'Site Colours';

    protected static string|\UnitEnum|null $navigationGroup = 'Appearance';

    protected static ?int $navigationSort = 3;

    /**
     * The scheme being previewed. A plain Livewire property rather than a form
     * field, because the picker is a row of pictures rather than a control.
     */
    public string $scheme = ChromeScheme::DEFAULT;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('manage_settings');
    }

    public function mount(): void
    {
        $colours = ChromeScheme::colours();

        $this->scheme = ChromeScheme::current();

        $this->form->fill([
            'chrome_custom' => SiteSetting::get(ChromeScheme::GROUP, 'chrome_custom', $colours['chrome']),
            'chrome_custom_deep' => SiteSetting::get(ChromeScheme::GROUP, 'chrome_custom_deep', $colours['deep']),
            'chrome_accent' => $colours['accent'],
        ]);
    }

    /** Back to exactly what the site ships with. */
    public function resetToDefault(): void
    {
        $this->scheme = ChromeScheme::DEFAULT;

        $default = ChromeScheme::SCHEMES[ChromeScheme::DEFAULT];

        // Written to the state the schema reads from rather than through
        // form->fill(), so this is the same method whether Livewire is driving
        // it or a test is.
        $this->data = array_merge($this->data, [
            'chrome_custom' => $default['chrome'],
            'chrome_custom_deep' => $default['deep'],
            'chrome_accent' => ChromeScheme::ACCENT_DEFAULT,
        ]);
    }

    /** Clicking a card. */
    public function choose(string $scheme): void
    {
        $this->scheme = $scheme === ChromeScheme::CUSTOM || array_key_exists($scheme, ChromeScheme::SCHEMES)
            ? $scheme
            : ChromeScheme::DEFAULT;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Your own colour')
                    ->description('Two shades: the masthead, and the darker strip and footer around it.')
                    ->visible(fn (): bool => $this->scheme === ChromeScheme::CUSTOM)
                    ->columns(2)
                    ->schema([
                        ColorPicker::make('chrome_custom')
                            ->label('Masthead')
                            ->required()
                            ->live(onBlur: true)
                            ->rule($this->readableRule())
                            ->helperText('White lettering sits on this, so it needs to be dark.'),
                        ColorPicker::make('chrome_custom_deep')
                            ->label('Strip and footer')
                            ->required()
                            ->live(onBlur: true)
                            ->rule($this->readableRule())
                            ->rule($this->darkerRule())
                            ->helperText('Usually a darker shade of the colour beside it.'),
                    ]),

                Section::make('The gold')
                    ->description('The thin rules, the dots and the edges that light up when you '
                        .'hover a card. Ornament only — nothing is read in it, so this one is free '
                        .'to be as bright as you like.')
                    ->schema([
                        ColorPicker::make('chrome_accent')
                            ->hiddenLabel()
                            ->live(onBlur: true)
                            ->rule($this->hexRule())
                            ->helperText('Leave it at '.ChromeScheme::ACCENT_DEFAULT.' for the shipped look.'),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * What the card for one scheme should draw.
     *
     * @return array{chrome: string, deep: string, soft: string, accent: string, contrast: float, readable: bool, ordered: bool}
     */
    public function previewFor(string $scheme): array
    {
        $accent = (string) ($this->data['chrome_accent'] ?? ChromeScheme::ACCENT_DEFAULT);

        if ($scheme === ChromeScheme::CUSTOM) {
            $default = ChromeScheme::SCHEMES[ChromeScheme::DEFAULT];

            return ChromeScheme::preview(
                (string) ($this->data['chrome_custom'] ?? $default['chrome']),
                (string) ($this->data['chrome_custom_deep'] ?? $default['deep']),
                $accent,
            );
        }

        $colours = ChromeScheme::SCHEMES[$scheme] ?? ChromeScheme::SCHEMES[ChromeScheme::DEFAULT];

        return ChromeScheme::preview($colours['chrome'], $colours['deep'], $accent);
    }

    /** Whether what is on screen differs from what the site is serving. */
    public function isUnsaved(): bool
    {
        return $this->scheme !== ChromeScheme::current();
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $values = [
            'chrome_scheme' => $this->scheme,
            'chrome_custom' => $state['chrome_custom'] ?? null,
            'chrome_custom_deep' => $state['chrome_custom_deep'] ?? null,
            'chrome_accent' => $state['chrome_accent'] ?? ChromeScheme::ACCENT_DEFAULT,
        ];

        foreach ($values as $key => $value) {
            SiteSetting::updateOrCreate(
                ['group' => ChromeScheme::GROUP, 'key' => $key],
                ['value' => $value, 'type' => 'text'],
            );
        }

        Notification::make()
            ->success()
            ->title('Colours saved')
            ->body('The site is using them now.')
            ->send();
    }

    /**
     * The text the chrome carries has to stay readable on it.
     *
     * Two things sit there, and the louder one is not the one that fails. The
     * masthead's lettering is white; the footer's body is a softened mix of
     * the chrome itself, so it lightens as the chrome does. A mid blue can
     * carry white at 5.5:1 and put its own footer text at 3.4:1.
     */
    /** Just a colour, for the one field where readability does not apply. */
    private function hexRule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (filled($value) && ChromeScheme::normalise((string) $value) === null) {
                $fail('That is not a colour I can read. Use a six-digit hex value, like #c9a227.');
            }
        };
    }

    /**
     * The deeper shade has to be the deeper one.
     *
     * Nothing about contrast catches this: a dark masthead with a pale strip
     * and footer passes every readability check one colour at a time, and
     * produces a page with a grey band stuck across the bottom of it.
     */
    private function darkerRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $chrome = $this->data['chrome_custom'] ?? null;

            if (blank($value) || blank($chrome)) {
                return;
            }

            if (! ChromeScheme::isDarkerThan((string) $value, (string) $chrome)) {
                $fail('This is lighter than the masthead colour, so the strip and footer would be '
                    .'paler than the header between them. Pick a darker shade.');
            }
        };
    }

    private function readableRule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (blank($value)) {
                return;
            }

            if (ChromeScheme::normalise((string) $value) === null) {
                $fail('That is not a colour I can read. Use a six-digit hex value, like #0f3562.');

                return;
            }

            if (ChromeScheme::isReadable((string) $value)) {
                return;
            }

            $white = ChromeScheme::contrastWithWhite((string) $value);
            $soft = ChromeScheme::contrastWithSoftText((string) $value);

            $fail($white < ChromeScheme::READABLE
                ? sprintf(
                    'The white lettering would not be readable on this colour (%.1f:1, and it needs %.1f:1). '
                    .'Try a darker shade of it.',
                    $white,
                    ChromeScheme::READABLE
                )
                : sprintf(
                    'The white lettering would be fine (%.1f:1), but the quieter text in the footer '
                    .'would not: it is mixed from this colour, and lands at %.1f:1 against it where it '
                    .'needs %.1f:1. Try a darker shade.',
                    $white,
                    $soft,
                    ChromeScheme::READABLE
                ));
        };
    }
}
