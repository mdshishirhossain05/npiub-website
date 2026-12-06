<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Support\AcademicsIndex;
use App\Support\MediaDisk;
use BackedEnum;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * A simple, plain-language editor for the homepage "Welcome" text. Each field
 * is clearly labelled so a non-technical editor can update the wording without
 * touching code. Values are stored as SiteSetting rows under the "home" group.
 */
class HomepageSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.homepage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Welcome Text';

    protected static ?string $title = 'Homepage Welcome Text';

    protected static string|\UnitEnum|null $navigationGroup = 'Home Page';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed> */
    public array $data = [];

    /** The setting keys this page manages, with their friendly defaults. */
    protected const KEYS = [
        'welcome_eyebrow' => 'Welcome to NPIUB',
        'welcome_lead' => 'A modern private university near Dhaka, dedicated to knowledge, character and national contribution.',
        'welcome_body_1' => 'Founded in 2015 in Manikganj, NPI University of Bangladesh brings together rigorous academics, experienced faculty and modern facilities to prepare graduates who lead and serve — across faculties of engineering, business and the arts.',
        'welcome_body_2' => 'Governed by a distinguished Board of Trustees and guided by its Syndicate and Academic Council, NPIUB is committed to academic integrity, innovation and enduring values.',
        'alumni_count' => '8',
        // The university's standing, set as a plate at the foot of the welcome
        // section. The wording belongs to whoever holds the letters it quotes,
        // so every word of it is a field.
        'creds_show' => '1',
        'creds_label' => 'The Standing of the University',
        'creds_1_title' => 'UGC & Govt. Approved',
        'creds_1_note' => 'Approved by the Government of the People’s Republic of Bangladesh and recognized by the University Grants Commission.',
        'creds_2_title' => '',
        'creds_2_note' => '',
        // Section eyebrows/titles shown down the home page.
        'lead_eyebrow' => 'Leadership',
        'lead_title' => 'Messages from Our Leadership',
        'academics_eyebrow' => 'Academics',
        'academics_title' => 'Faculties & Programmes',
        // Which of the two arrangements the faculties section uses. The
        // reasoning for having two lives in App\Support\AcademicsIndex.
        'academics_style' => AcademicsIndex::DEFAULT,
        'news_eyebrow' => 'Newsroom',
        'news_title' => 'News & Events',
        'events_eyebrow' => 'Upcoming Events',
        'research_eyebrow' => 'Knowledge',
        'research_title' => 'Research & Publications',
        'alumni_eyebrow' => 'Our Graduates',
        'alumni_title' => 'Alumni Spotlight',
        'gallery_eyebrow' => 'Campus Life',
        'gallery_title' => 'Moments from NPIUB',
        'cta_title' => 'Begin your journey at NPIUB.',
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('manage_settings');
    }

    public function mount(): void
    {
        $state = [];

        foreach (self::KEYS as $key => $default) {
            $state[$key] = SiteSetting::get('home', $key, $default);
        }

        // Settings are stored as text, so a switch arrives as '1' or '0'.
        $state['creds_show'] = filter_var($state['creds_show'], FILTER_VALIDATE_BOOLEAN);

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Welcome section')
                    ->description('The introductory text shown near the top of the home page.')
                    ->schema([
                        TextInput::make('welcome_eyebrow')
                            ->label('Small label above the heading')
                            ->maxLength(60)
                            ->helperText('A short line, e.g. Welcome to NPIUB.'),
                        Textarea::make('welcome_lead')
                            ->label('Large headline sentence')
                            ->rows(3)
                            ->maxLength(220)
                            ->helperText('The big statement shown in the serif font.'),
                        // The two paragraphs somebody actually reads on the
                        // home page. The headline above them stays plain: it is
                        // set in the serif display face at a fixed size, and
                        // formatting inside it fights the design rather than
                        // helping it.
                        RichEditor::make('welcome_body_1')
                            ->label('First paragraph')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('The opening paragraph of the introduction.'),
                        RichEditor::make('welcome_body_2')
                            ->label('Second paragraph')
                            ->fileAttachmentsDisk(MediaDisk::name())
                            ->helperText('The closing paragraph of the introduction.'),
                    ]),

                Section::make('Approval & recognition')
                    ->description('Shown as a plate at the foot of the welcome section on the home page. Use the exact wording from your approval and recognition letters — these are the university’s own claims, not decoration.')
                    ->schema([
                        Toggle::make('creds_show')
                            ->label('Show this on the home page')
                            ->helperText('The short line along the top bar of every page is separate, and stays either way.'),
                        TextInput::make('creds_label')
                            ->label('Small label above')
                            ->maxLength(70)
                            ->helperText('Leave blank for no label.'),
                        TextInput::make('creds_1_title')
                            ->label('First — the claim')
                            ->maxLength(60)
                            ->helperText('Short and in title case, e.g. Government Approved. Clearing this removes it from the plate.'),
                        TextInput::make('creds_1_note')
                            ->label('First — the authority')
                            ->maxLength(160)
                            ->helperText('One sentence naming who approved it.'),
                        TextInput::make('creds_2_title')
                            ->label('Second — the claim')
                            ->maxLength(60)
                            ->helperText('e.g. UGC Recognized.'),
                        TextInput::make('creds_2_note')
                            ->label('Second — the authority')
                            ->maxLength(160),
                    ]),

                Section::make('Alumni spotlight')
                    ->description('The “Notable Alumni” section on the home page.')
                    ->schema([
                        TextInput::make('alumni_count')
                            ->label('How many alumni to show')
                            ->numeric()
                            ->minValue(3)
                            ->maxValue(20)
                            ->helperText('Number of alumni cards in the home-page spotlight (3–20). Featured alumni are shown first, then the most recent.'),
                    ]),

                Section::make('Faculties & Programmes')
                    ->description('How the list of faculties and departments is arranged on the home page.')
                    ->collapsed()
                    ->schema([
                        Radio::make('academics_style')
                            ->label('Arrangement')
                            ->options(AcademicsIndex::options())
                            ->descriptions(AcademicsIndex::notes())
                            ->default(AcademicsIndex::DEFAULT)
                            ->required(),
                    ]),

                Section::make('Section headings')
                    ->description('The small label and heading above each block on the home page. Leave a field blank to keep the default.')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        TextInput::make('lead_eyebrow')->label('Leadership — small label'),
                        TextInput::make('lead_title')->label('Leadership — heading'),
                        TextInput::make('academics_eyebrow')->label('Academics — small label'),
                        TextInput::make('academics_title')->label('Academics — heading'),
                        TextInput::make('news_eyebrow')->label('News — small label'),
                        TextInput::make('news_title')->label('News — heading'),
                        TextInput::make('events_eyebrow')->label('Events — small label')->columnSpanFull(),
                        TextInput::make('research_eyebrow')->label('Research — small label'),
                        TextInput::make('research_title')->label('Research — heading'),
                        TextInput::make('alumni_eyebrow')->label('Alumni — small label'),
                        TextInput::make('alumni_title')->label('Alumni — heading'),
                        TextInput::make('gallery_eyebrow')->label('Gallery — small label'),
                        TextInput::make('gallery_title')->label('Gallery — heading'),
                        TextInput::make('cta_title')->label('Closing call-to-action heading')->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (self::KEYS as $key => $default) {
            $value = $state[$key] ?? null;

            // A switch comes back as a boolean; the column holds text.
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            SiteSetting::updateOrCreate(
                ['group' => 'home', 'key' => $key],
                ['value' => $value, 'type' => 'text'],
            );
        }

        Notification::make()
            ->success()
            ->title('Homepage text saved')
            ->send();
    }
}
