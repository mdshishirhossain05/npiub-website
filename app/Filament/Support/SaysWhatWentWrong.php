<?php

namespace App\Filament\Support;

use Filament\Notifications\Notification;
use Filament\Pages\BasePage;
use Illuminate\Validation\ValidationException;

/**
 * When a form will not save, say why in the message that pops up.
 *
 * Filament's own behaviour is to mark the offending fields red and leave the
 * toast out entirely. That is fine on a short form and no use at all on this
 * one: a person has eleven sections, most of them collapsed, so the field
 * that stopped the save is often not on screen — and an editor who presses
 * Create and sees nothing happen concludes the panel is broken. That is
 * precisely what happened with the deleted-slug crash: three editors reported
 * "error", none of them could say which field, because nothing on screen
 * named one.
 *
 * So the toast carries the real reason. Not "Validation failed" — the actual
 * sentences, the ones written to be acted on, with the field they belong to.
 *
 * One registration covers every page in the panel: resource create and edit
 * screens, the settings pages, and anything added later, because they all
 * descend from BasePage.
 */
class SaysWhatWentWrong
{
    /** Beyond this many, the toast becomes a wall of text nobody reads. */
    private const SHOW_AT_MOST = 4;

    public static function register(): void
    {
        BasePage::$reportValidationErrorUsing = static function (ValidationException $exception): void {
            $messages = collect($exception->errors())->flatten()->filter()->values();

            if ($messages->isEmpty()) {
                return;
            }

            Notification::make()
                ->danger()
                ->title(self::title($messages->count()))
                ->body(self::body($messages->all()))
                // Long enough to read three sentences about a deleted record
                // and still find the field. The default five seconds is not.
                ->persistent()
                ->send();
        };
    }

    /** Public so the wording can be asserted without standing up a page. */
    public static function title(int $count): string
    {
        return $count === 1
            ? 'Not saved — one thing needs fixing first'
            : "Not saved — {$count} things need fixing first";
    }

    /**
     * @param  array<int, string>  $messages
     */
    public static function body(array $messages): string
    {
        $shown = array_slice($messages, 0, self::SHOW_AT_MOST);
        $hidden = count($messages) - count($shown);

        $lines = array_map(fn (string $message): string => '• '.e($message), $shown);

        if ($hidden > 0) {
            $lines[] = $hidden === 1
                ? '• and one more, marked in red on the form.'
                : "• and {$hidden} more, marked in red on the form.";
        }

        // Filament sanitises this and allows simple tags, so <br> is safe and
        // each message is escaped on the way in regardless.
        return implode('<br>', $lines);
    }
}
