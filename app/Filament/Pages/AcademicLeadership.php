<?php

namespace App\Filament\Pages;

use App\Models\Faculty;
use App\Models\Person;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Every faculty's Dean, on one screen.
 *
 * The Dean lives on the faculty row, so changing one meant opening Academics
 * → Faculties → that faculty → scrolling to a field; four faculties meant
 * four journeys, and nothing anywhere said that was where deans came from.
 * This writes to exactly the same column. It is not a new home for the data,
 * it is a place to see and change it, and the old route still works.
 *
 * It used to carry an Adviser as well, whose card stood above the deans on
 * the public page. That card is gone at the owner's request — the Advisory
 * Body has a page of its own, with the Chief Advisor at the head of it — so
 * the control is gone with it. A setting that still saves but no longer
 * changes anything on the site is worse than no setting: somebody chooses a
 * name, presses Save, is told it worked, and nothing appears.
 *
 * The pages.feature_person_id column is untouched. Whoever was chosen is
 * still recorded there, and the Pages screen still exposes the field for the
 * pages that do draw it.
 */
class AcademicLeadership extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected string $view = 'filament.pages.academic-leadership';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Deans of Faculty';

    protected static ?string $title = 'Deans of Faculty';

    protected static string|\UnitEnum|null $navigationGroup = 'Academics';

    /** Above Faculties, because this is the page somebody comes looking for. */
    protected static ?int $navigationSort = 0;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('manage_content');
    }

    public function mount(): void
    {
        $state = [];

        foreach (self::faculties() as $faculty) {
            $state['dean_'.$faculty->id] = $faculty->dean_person_id;
        }

        $this->form->fill($state);
    }

    /**
     * The faculties, in the order the rest of the site puts them.
     *
     * `priority` and not `sort_order`: this table has no such column, and
     * SQLite accepted the name in silence while MySQL — which is what the
     * university's server runs — rejected it and took the whole page down with
     * a 500. The test suite runs on SQLite, so nothing here caught it.
     *
     * @return Collection<int, Faculty>
     */
    private static function faculties()
    {
        return Faculty::query()->orderBy('priority')->orderBy('name')->get();
    }

    /**
     * Everyone who could hold one of these posts, newest names last so the list
     * reads the way the People section does.
     *
     * @return array<int, string>
     */
    private static function people(): array
    {
        return Person::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public function form(Schema $schema): Schema
    {
        $faculties = self::faculties();
        $people = self::people();

        $deans = $faculties->map(fn (Faculty $faculty) => Select::make('dean_'.$faculty->id)
            ->label($faculty->name)
            ->options($people)
            ->searchable()
            ->native(false)
            ->placeholder('No dean assigned')
            ->helperText('Shown on Deans of Faculty, and on this faculty’s own page.'))->all();

        return $schema
            ->components([
                Section::make('Deans')
                    ->description($faculties->isEmpty()
                        ? 'No faculties have been created yet. Add one under Academics → Faculties and it will appear here.'
                        : 'One dean for each faculty. This is the same setting as the Dean field on the faculty itself — changing it in either place changes the same thing.')
                    ->columns(2)
                    ->schema($deans),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (self::faculties() as $faculty) {
            $chosen = $state['dean_'.$faculty->id] ?? null;

            if ((int) $faculty->dean_person_id === (int) $chosen) {
                continue;
            }

            $faculty->dean_person_id = $chosen ?: null;
            $faculty->save();
        }

        Cache::flush();

        Notification::make()
            ->success()
            ->title('Academic leadership saved')
            ->body('The Deans of Faculty page now shows these people.')
            ->send();
    }
}
