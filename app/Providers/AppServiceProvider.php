<?php

namespace App\Providers;

use App\Filament\Support\SaysWhatWentWrong;
use App\Models\Alumnus;
use App\Models\GalleryAlbum;
use App\Models\Notice;
use App\Models\Person;
use App\Models\Program;
use App\Models\User;
use App\Policies\UserPolicy;
use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Components\Section;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The content a department editor is fenced to. Departments themselves are
     * absent on purpose: a department editor edits their own department's page
     * but never creates or reassigns one, so there is nothing to force.
     *
     * @var array<int, class-string<Model>>
     */
    private const DEPARTMENT_SCOPED_MODELS = [
        Person::class,
        Program::class,
        Alumnus::class,
        GalleryAlbum::class,
        Notice::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Super admins bypass permission checks — except on staff accounts,
        // where UserPolicy must always have the final word. Without this
        // carve-out the bypass would let any super admin delete the owner.
        Gate::before(function ($user, string $ability, array $arguments = []) {
            $subject = $arguments[0] ?? null;
            $isUserSubject = $subject instanceof User
                || (is_string($subject) && is_a($subject, User::class, true));

            if ($isUserSubject) {
                return null;
            }

            return $user->hasRole('super_admin') ? true : null;
        });

        Gate::policy(User::class, UserPolicy::class);

        // A department editor's records always belong to their own department,
        // whatever the submitted form says. Locking the field in the interface
        // is the visible half; this is the half that holds when a request is
        // crafted by hand, and it covers creating and editing alike.
        foreach (self::DEPARTMENT_SCOPED_MODELS as $model) {
            $model::saving(function ($record) {
                $user = auth()->user();

                if ($user?->isDepartmentEditor() && filled($user->department_id)) {
                    $record->department_id = $user->department_id;
                }
            });
        }

        // Record when each account last signed in, so an administrator can see
        // which staff accounts are actually in use.
        Event::listen(Login::class, function (Login $event) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        });

        // A form that refuses to save says why, in the message that pops up,
        // on every screen in the panel. Filament's own behaviour is to mark
        // the field red and show nothing else, which on a form with eleven
        // collapsed sections means pressing Create and watching nothing
        // happen. Registered once; BasePage is above every page there is.
        SaysWhatWentWrong::register();

        // Admin forms: stack every section full-width so the panel reads as a
        // single, tidy column instead of a ragged two-column grid that leaves
        // large empty gaps whenever two side-by-side sections differ in height.
        Section::configureUsing(fn (Section $section) => $section->columnSpanFull());

        // Every rich editor in the panel gets a justify button. Filament ships
        // the tool but leaves it out of the default toolbar, so an editor could
        // see left, centre and right and reasonably conclude the site could not
        // justify anything. The rest of the row is Filament's own default,
        // repeated here because there is no way to append to it.
        RichEditor::configureUsing(function (RichEditor $editor): void {
            $editor->toolbarButtons([
                ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                ['h2', 'h3'],
                ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                [
                    'table',
                    ...($editor->hasFileAttachments(default: true) ? ['attachFiles'] : []),
                ],
                ['undo', 'redo'],
            ]);
        });
    }
}
