<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Support\InitialsAvatarProvider;
use App\Filament\Widgets\OverviewStats;
use App\Support\Crest;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // When a request to the server fails, say which failure it was.
            //
            // Filament's one message for all of them — "Error while loading
            // page. There was an error while attempting to load this page.
            // Please try again later." — is wrong twice over on the common
            // ones: trying again later does nothing about an expired session,
            // and nothing about a duplicate web address either. It is also
            // what three editors saw while adding faculty members, and it told
            // them so little that none of them could say which field had
            // caused it.
            //
            // Each of these says what happened, whether anything was saved,
            // and what the person in front of it can do now.
            ->registerErrorNotification(
                title: 'Your session has expired',
                body: 'You were signed out for being away a while. Copy anything you have typed, open the panel again in a new tab, sign in, and paste it back — this page cannot save as it is.',
                statusCode: 419,
            )
            ->registerErrorNotification(
                title: 'You do not have permission for that',
                body: 'Nothing was changed. If this is part of your work, ask an administrator to widen your role under Users.',
                statusCode: 403,
            )
            ->registerErrorNotification(
                title: 'That is not here any more',
                body: 'Somebody may have deleted it while you had this page open. Go back to the list and refresh it.',
                statusCode: 404,
            )
            ->registerErrorNotification(
                title: 'The server refused to finish that',
                body: 'Nothing has been saved. Take a screenshot of this, note the time, and send both to the site administrator — the reason is written in the server log and can be read there.',
                statusCode: 500,
            )
            // Staff set their own password: the invitation email and the
            // "Forgot password" link both land on this page. No password is
            // ever typed by one person on behalf of another, and none is ever
            // sent through email.
            ->passwordReset()
            // Everyone can change their own name, photo and password without
            // asking an administrator — and a new email address is confirmed
            // at the new address before it takes effect, so nobody can lock
            // themselves out with a typo.
            ->profile(EditProfile::class, isSimple: false)
            ->emailChangeVerification()
            // Initials are drawn here rather than fetched from ui-avatars.com,
            // so the panel does not depend on a third-party service and no
            // staff member's name is sent to one.
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->brandName('NPIUB Admin')
            ->brandLogo(Crest::at(48))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/favicon-32.png'))
            ->colors([
                'primary' => Color::hex('#0f5a34'),
                'gray' => Color::Slate,
            ])
            ->font('Inter')
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Home Page'),
                NavigationGroup::make('Pages & Info'),
                NavigationGroup::make('Appearance'),
                NavigationGroup::make('Academics'),
                NavigationGroup::make('People'),
                NavigationGroup::make('News & Media'),
                NavigationGroup::make('Messages'),
                NavigationGroup::make('Administration'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                OverviewStats::class,
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
