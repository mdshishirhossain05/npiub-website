<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions\Action;

/**
 * One place to define how the drag-to-reorder control is presented.
 *
 * Filament renders the reorder toggle as a bare icon, which gives an editor no
 * clue what it does. Every list that supports ordering passes this to
 * `reorderRecordsTriggerAction()` so the control is labelled and explained the
 * same way across the whole panel.
 */
class ReorderHint
{
    public static function action(): Closure
    {
        return fn (Action $action) => $action
            ->label('Reorder')
            ->tooltip('Turn this on, then drag the rows to set the order they appear in on the website.')
            ->button()
            ->outlined();
    }
}
