<?php

namespace App\Filament\Resources\Users\Widgets;

use App\Support\StaffInvitation;
use Filament\Widgets\Widget;

/**
 * Says plainly, before anybody tries, that this site cannot send email.
 *
 * Without it the first sign is a new member of staff who never receives their
 * invitation — and the person who created the account has no reason to suspect
 * the site rather than the recipient's inbox. Software that knows it cannot do
 * something should say so.
 */
class EmailNotConfigured extends Widget
{
    protected string $view = 'filament.resources.users.widgets.email-not-configured';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -1;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return ! StaffInvitation::canDeliverEmail();
    }
}
