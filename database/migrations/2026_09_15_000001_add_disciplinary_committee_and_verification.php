<?php

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * Two pages the university asked for, and the one navigation link that needs
 * writing down rather than deriving.
 *
 * The Offices menu builds itself from the pages in that group, in their sort
 * order, so the Disciplinary Committee needs nothing but a page in the right
 * place — it appears in the navigation, in the office sidebar and in the
 * office listing on its own. The three offices that sat after the Central
 * Library move down one to make room for it.
 *
 * Student Verification is a page rather than a link into a system we do not
 * have. Employers and institutions write in to confirm a graduate's award, and
 * the page says how — which is a real service, whereas a menu item pointing at
 * a portal nobody has built is a dead end wearing a tie. The top bar link is
 * an ordinary menu item, so the day there is a verification portal, its
 * address goes in from Appearance → Navigation and the page stops being the
 * destination.
 *
 * Nothing already written is touched: a page that exists is left exactly as it
 * is, and running this twice changes nothing the second time.
 */
return new class extends Migration
{
    private const DISCIPLINARY = 'disciplinary-committee';

    private const VERIFICATION = 'student-verification';

    public function up(): void
    {
        // Guarded together: making room shifts every office below the library,
        // and doing that on a second run would shift them again — the page is
        // created once, so the room is made once.
        if (! Page::withTrashed()->where('slug', self::DISCIPLINARY)->exists()) {
            $this->makeRoomAfterTheLibrary();
            $this->disciplinaryCommittee();
        }

        $this->studentVerification();
        $this->topBarLink();
    }

    public function down(): void
    {
        MenuItem::where('url', '/'.self::VERIFICATION)->delete();

        // Only while still untouched — a page somebody has since edited is
        // theirs, not this migration's, and its wording should survive a
        // rollback of the migration that first put it there.
        foreach ([self::DISCIPLINARY, self::VERIFICATION] as $slug) {
            $page = Page::withTrashed()->where('slug', $slug)->first();

            if ($page && $page->updated_at?->equalTo($page->created_at)) {
                $page->forceDelete();
            }
        }
    }

    /**
     * The Central Library sits at 8 and the offices after it at 9, 10 and 11.
     * The committee belongs directly beneath the library, so those three move
     * down — by position rather than by name, so a site whose offices have
     * been reordered by hand is shifted correctly rather than assumed about.
     */
    private function makeRoomAfterTheLibrary(): void
    {
        $library = Page::where('slug', 'library')->first();

        if (! $library) {
            return;
        }

        Page::where('menu_group', Page::GROUP_OFFICES)
            ->where('sort_order', '>', $library->sort_order)
            ->increment('sort_order');
    }

    private function disciplinaryCommittee(): void
    {
        $offices = Page::where('slug', 'offices')->first();
        $library = Page::where('slug', 'library')->first();

        Page::create([
            'title' => 'Disciplinary Committee',
            'slug' => self::DISCIPLINARY,
            'menu_group' => Page::GROUP_OFFICES,
            'parent_id' => $offices?->id,
            'sort_order' => ($library->sort_order ?? 8) + 1,
            'icon' => 'shield-check',
            'is_published' => true,
            'show_in_menu' => true,
            'excerpt' => 'Student conduct, inquiries and the university’s disciplinary procedure.',
            'content' => implode('', [
                '<p>The Disciplinary Committee of NPI University of Bangladesh considers matters of student '
                .'conduct referred to it and recommends action to the university authority. It exists so that '
                .'complaints and allegations are examined by a standing body under a settled procedure, rather '
                .'than case by case.</p>',
                '<p>The committee ordinarily deals with:</p>',
                '<ul>'
                .'<li>Breaches of the university’s code of conduct and campus rules</li>'
                .'<li>Examination irregularities referred by the Controller of Examinations</li>'
                .'<li>Ragging, harassment and behaviour that affects the safety of others</li>'
                .'<li>Damage to university property</li>'
                .'<li>Appeals against disciplinary decisions taken at a lower level</li>'
                .'</ul>',
                '<h2>How the procedure works</h2>',
                '<p>A matter reaches the committee through the Office of the Proctor or the Registrar. The '
                .'student concerned is informed in writing of what is alleged and is given an opportunity to '
                .'be heard before any recommendation is made. The committee records its findings and forwards '
                .'its recommendation to the Vice-Chancellor, and the decision is communicated to the student '
                .'in writing.</p>',
                '<h2>Making a complaint</h2>',
                '<p>Students, staff and guardians may raise a concern through the '
                .'<a href="/office-proctor">Office of the Proctor</a> or the '
                .'<a href="/office-registrar">Office of the Registrar</a>. Complaints are treated in '
                .'confidence so far as a fair inquiry allows.</p>',
            ]),
        ]);
    }

    private function studentVerification(): void
    {
        if (Page::withTrashed()->where('slug', self::VERIFICATION)->exists()) {
            return;
        }

        Page::create([
            'title' => 'Student Verification',
            'slug' => self::VERIFICATION,
            'is_published' => true,
            // Reached from the top bar, so it does not need a second place in
            // the main navigation as well.
            'show_in_menu' => false,
            'excerpt' => 'How employers and institutions confirm a student’s enrolment or a graduate’s award.',
            'content' => implode('', [
                '<p>Employers, universities and other institutions may ask NPI University of Bangladesh to '
                .'confirm that a person studied here and that a certificate or transcript they hold is '
                .'genuine. Verification is issued by the university, in writing.</p>',
                '<h2>What to send</h2>',
                '<ul>'
                .'<li>The student’s full name as it appears on the certificate</li>'
                .'<li>Student ID or registration number</li>'
                .'<li>Programme and the year of completion</li>'
                .'<li>A scanned copy of the certificate or transcript being verified</li>'
                .'<li>The name of the organisation making the request, and who to reply to</li>'
                .'</ul>',
                '<h2>Where to send it</h2>',
                '<p>Requests go to the <a href="/office-registrar">Office of the Registrar</a>, whose '
                .'address, telephone number and email are on the <a href="/contact">Contact</a> page. A '
                .'request from an organisation should come on its own letterhead or from its official '
                .'email address.</p>',
                '<h2>Current students</h2>',
                '<p>Students who need a certificate of enrolment, a bona fide certificate or a testimonial '
                .'should apply to the Office of the Registrar. Results and academic records are held by the '
                .'<a href="/office-controller">Controller of Examinations</a>.</p>',
            ]),
        ]);
    }

    /**
     * Placed straight after the i-EMS Portal, or at the end if the top bar has
     * been rearranged and that item is no longer there.
     */
    private function topBarLink(): void
    {
        $menu = Menu::where('location', 'topbar')->first();

        if (! $menu) {
            return;
        }

        if (MenuItem::where('menu_id', $menu->id)->where('url', '/'.self::VERIFICATION)->exists()) {
            return;
        }

        $after = MenuItem::where('menu_id', $menu->id)
            ->whereNull('parent_id')
            ->get()
            ->first(fn (MenuItem $item) => str_contains(strtolower((string) $item->label), 'i-ems'));

        $sort = $after
            ? $after->sort_order + 1
            : ((int) MenuItem::where('menu_id', $menu->id)->whereNull('parent_id')->max('sort_order')) + 1;

        if ($after) {
            MenuItem::where('menu_id', $menu->id)
                ->whereNull('parent_id')
                ->where('sort_order', '>=', $sort)
                ->increment('sort_order');
        }

        MenuItem::create([
            'menu_id' => $menu->id,
            'type' => MenuItem::TYPE_LINK,
            'label' => 'Student Verification',
            'url' => '/'.self::VERIFICATION,
            'sort_order' => $sort,
            'is_active' => true,
        ]);
    }
};
