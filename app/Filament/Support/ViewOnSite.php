<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * A shared "open this on the website" action.
 *
 * Editors constantly want to check how a record actually looks to a visitor.
 * Every resource that has a public page uses this, so the control looks and
 * behaves the same everywhere.
 */
class ViewOnSite
{
    public static function make(Closure $url): Action
    {
        return Action::make('viewOnSite')
            ->label('View')
            ->tooltip('Open this on the website in a new tab')
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->url($url)
            ->openUrlInNewTab();
    }
}
