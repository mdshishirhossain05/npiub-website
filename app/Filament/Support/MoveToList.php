<?php

namespace App\Filament\Support;

use App\Models\Person;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Moves a person from one list to another — a faculty member added by mistake
 * under Officers & Staff, an officer who has become a Pro-Vice-Chancellor.
 *
 * Which list a person appears in is their `type`, and the type is fixed by the
 * resource they were created under. Without this, correcting a mistake means
 * deleting the person and entering them again: their photograph, their
 * degrees, their publications, all typed a second time. Nobody should have to
 * call a developer because they clicked the wrong menu item.
 *
 * The move also clears what cannot follow them. An officer carries an office
 * and may head it; a faculty member belongs to a department; a trustee has
 * neither. Carrying those across would leave a trustee silently holding the
 * Registrar's office — invisible in the admin panel, and plain to see on the
 * website.
 */
class MoveToList
{
    /** The five lists a person can live in, by the type that puts them there. */
    private const LISTS = [
        Person::TYPE_FACULTY => 'Faculty Members',
        Person::TYPE_OFFICER => 'Officers & Staff',
        Person::TYPE_LEADERSHIP => 'University Leadership',
        Person::TYPE_ADVISER => 'Advisers',
        Person::TYPE_TRUSTEE => 'Board of Trustees',
        Person::TYPE_SYNDICATE => 'Syndicate',
        Person::TYPE_ACADEMIC_COUNCIL => 'Academic Council',
    ];

    /**
     * The sidebar item a person of this type lives under. Anything that has to
     * send an editor to the right list asks here, rather than keeping a second
     * copy of the map that would drift from this one.
     */
    public static function listName(string $type): string
    {
        return self::LISTS[$type] ?? 'People';
    }

    public static function make(string $currentType): ActionGroup
    {
        $actions = [];

        foreach (self::LISTS as $type => $label) {
            if ($type === $currentType) {
                continue;
            }

            $actions[] = Action::make('moveTo'.Str::studly($type))
                ->label($label)
                ->icon(Heroicon::OutlinedArrowRightOnRectangle)
                ->requiresConfirmation()
                ->modalHeading('Move to '.$label)
                ->modalDescription(self::warningFor($type))
                ->modalSubmitActionLabel('Move')
                ->action(function (Person $record) use ($type, $label): void {
                    $record->moveToList($type);

                    Notification::make()
                        ->success()
                        ->title($record->name.' moved to '.$label)
                        ->body('Everything else about them was kept.')
                        ->send();
                });
        }

        return ActionGroup::make($actions)
            ->label('Move to another list')
            ->tooltip('Move this person to a different list without re-entering them')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('gray');
    }

    /**
     * Says plainly what will be dropped, before it is dropped. The person is
     * kept whole otherwise — name, photograph, degrees, publications and all.
     */
    private static function warningFor(string $type): string
    {
        return match ($type) {
            Person::TYPE_TRUSTEE => 'Their department and their office will be cleared, because a trustee holds neither. Everything else is kept.',
            Person::TYPE_ACADEMIC_COUNCIL => 'Their office will be cleared, because a seat on the council is not a post in an office. Everything else is kept — including their department, since most of the council teach.',
            Person::TYPE_FACULTY => 'Their office will be cleared, because the office pages list officers rather than teaching staff. Everything else is kept.',
            Person::TYPE_ADVISER => 'They will no longer head an office, because an adviser advises the university rather than running one of its offices. Their office, if they have one, is kept — they will be listed among its people. Everything else is kept.',
            default => 'Their department is kept, and so is everything else about them.',
        };
    }
}
