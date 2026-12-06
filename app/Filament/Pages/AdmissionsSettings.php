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
 * Plain-language editor for the static text on the public Admissions page —
 * the intro line, the "how to apply" steps and the required-documents list.
 * Stored as SiteSetting rows under the "admissions" group; the page falls back
 * to sensible defaults, so leaving a field blank simply restores the default.
 */
class AdmissionsSettings extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.admissions-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Admissions Page';

    protected static ?string $title = 'Admissions Page Text';

    protected static string|\UnitEnum|null $navigationGroup = 'Pages & Info';

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed> */
    public array $data = [];

    public const DEFAULT_INTRO = 'Everything you need to start your application at NPI University of Bangladesh.';

    /** @var array<int, array<string, string>> */
    public const DEFAULT_STEPS = [
        ['title' => 'Choose your programme', 'description' => 'Explore departments and pick the programme that fits your goals.'],
        ['title' => 'Submit an inquiry', 'description' => 'Fill in the form and our admissions team will reach out with details.'],
        ['title' => 'Complete your application', 'description' => 'Provide required documents and academic records.'],
        ['title' => 'Enrol', 'description' => 'Confirm your seat and begin your journey at NPIUB.'],
    ];

    /** @var array<int, string> */
    public const DEFAULT_DOCUMENTS = [
        'Completed application form',
        'SSC & HSC (or equivalent) certificates and transcripts',
        'Recent passport-size photographs',
        'National ID / birth certificate copy',
        "Guardian's National ID copy",
        'Migration / testimonial (if applicable)',
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('manage_settings');
    }

    public function mount(): void
    {
        $steps = SiteSetting::get('admissions', 'steps');
        $documents = SiteSetting::get('admissions', 'documents');

        $this->form->fill([
            'intro' => SiteSetting::get('admissions', 'intro', self::DEFAULT_INTRO),
            'steps' => filled($steps) ? json_decode($steps, true) : self::DEFAULT_STEPS,
            // A "simple" repeater stores a flat list of strings.
            'documents' => filled($documents) ? json_decode($documents, true) : self::DEFAULT_DOCUMENTS,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Intro')
                    ->description('The sentence shown under the "Admissions" heading at the top of the page.')
                    ->schema([
                        Textarea::make('intro')
                            ->label('Intro sentence')
                            ->rows(2)
                            ->maxLength(300)
                            ->helperText('The opening line under the “Admissions” heading on the Admissions page.'),
                    ]),

                Section::make('How to apply — steps')
                    ->description('The numbered steps shown under "A simple, four-step process". Drag to reorder.')
                    ->schema([
                        Repeater::make('steps')
                            ->label('')
                            ->helperText('The numbered “How to apply” steps shown on the Admissions page. Drag to reorder.')
                            ->schema([
                                TextInput::make('title')->required()->placeholder('e.g. Choose your programme'),
                                Textarea::make('description')->rows(2)->placeholder('A short explanation of this step.'),
                            ])
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? 'New step')
                            ->collapsed()
                            ->reorderableWithButtons()
                            ->addActionLabel('Add step')
                            ->defaultItems(0),
                    ]),

                Section::make('Required documents')
                    ->description('The checklist shown under "Required documents". Drag to reorder.')
                    ->schema([
                        Repeater::make('documents')
                            ->label('')
                            ->helperText('The checklist of papers an applicant must bring. Drag to reorder.')
                            ->simple(
                                TextInput::make('text')->required()->placeholder('e.g. Completed application form'),
                            )
                            ->reorderableWithButtons()
                            ->addActionLabel('Add document')
                            ->defaultItems(0),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $steps = collect($state['steps'] ?? [])
            ->filter(fn ($s) => filled($s['title'] ?? null))
            ->map(fn ($s) => ['title' => $s['title'], 'description' => $s['description'] ?? ''])
            ->values()->all();

        $documents = collect($state['documents'] ?? [])
            ->map(fn ($d) => is_array($d) ? ($d['text'] ?? '') : $d)
            ->map(fn ($d) => trim((string) $d))
            ->filter()->values()->all();

        $values = [
            'intro' => ['value' => $state['intro'] ?? null, 'type' => 'text'],
            'steps' => ['value' => json_encode($steps), 'type' => 'json'],
            'documents' => ['value' => json_encode($documents), 'type' => 'json'],
        ];

        foreach ($values as $key => $payload) {
            SiteSetting::updateOrCreate(
                ['group' => 'admissions', 'key' => $key],
                $payload,
            );
        }

        Notification::make()
            ->success()
            ->title('Admissions page text saved')
            ->send();
    }
}
