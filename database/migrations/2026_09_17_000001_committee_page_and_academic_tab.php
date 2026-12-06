<?php

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Two corrections asked for by the university.
 *
 * The page under About was named for one committee, but it is meant to hold
 * all of them — so it becomes "Committee", with the disciplinary committee as
 * the first entry on it rather than the whole of it.
 *
 * And "Academic Information" comes off the Academic tab. Only the menu entry
 * goes; the page itself stays in Pages, so nothing written on it is lost and
 * it can be put back with one link.
 *
 * The approval wording changes too — "Govt. & UGC Approved" is how the
 * university says it. Changing the code defaults is not enough on a site where
 * somebody has already pressed Save, so the stored rows move as well, but only
 * where they still hold the old default. Anything typed by hand is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->renameTheCommitteePage();
        $this->removeAcademicInformationFromTheTab();
        $this->adoptTheUniversitysWording();
    }

    public function down(): void
    {
        // The menu entry cannot be restored without inventing its position, and
        // the page rename is the state the university asked for. Nothing here
        // is destructive enough to need undoing.
    }

    private function renameTheCommitteePage(): void
    {
        $page = Page::where('slug', 'disciplinary-committee')->first();

        if (! $page) {
            return;
        }

        $existing = trim((string) $page->content);

        $page->update([
            'title' => 'Committee',
            'slug' => 'committee',
            'eyebrow' => null,
            'content' => $this->committeeContent($existing),
            'meta_title' => null,
            'meta_description' => 'The standing committees of NPI University of Bangladesh, their remit and how matters reach them.',
        ]);
    }

    /**
     * Keep whatever was written about the disciplinary committee and put a
     * heading above it, so the page reads as one of several from the first day
     * rather than as a page that was renamed and left alone.
     */
    private function committeeContent(string $existing): string
    {
        $intro = '<p>The university does much of its work through standing committees. Each is '
            .'constituted under the Academic Council, keeps its own minutes, and reports to the '
            .'authority that formed it. The committees currently constituted are listed below.</p>';

        if ($existing === '') {
            return $intro;
        }

        return $intro.'<h2>Disciplinary Committee</h2>'.$existing;
    }

    private function removeAcademicInformationFromTheTab(): void
    {
        MenuItem::where('url', '/academic-information')->delete();
    }

    /**
     * Move only the rows that still say what the code used to say. A value the
     * university has already edited is theirs, and this has no business
     * overwriting it.
     */
    private function adoptTheUniversitysWording(): void
    {
        $moves = [
            ['site', 'topbar_text', 'Govt. Approved & UGC Recognized', 'Govt. & UGC Approved'],
            ['home', 'masthead_ledger',
                'Established 2015 · Manikganj, Dhaka · Govt. Approved & UGC Recognized',
                'Established 2015 · Manikganj, Dhaka · Govt. & UGC Approved'],
            ['home', 'creds_1_title', 'Government Approved', 'Govt. & UGC Approved'],
            ['home', 'creds_1_note',
                'Approved by the Government of the People’s Republic of Bangladesh.',
                'Approved by the Government of the People’s Republic of Bangladesh and recognized by the University Grants Commission.'],
            ['home', 'creds_2_title', 'UGC Recognized', ''],
            ['home', 'creds_2_note', 'Recognized by the University Grants Commission of Bangladesh.', ''],
        ];

        foreach ($moves as [$group, $key, $was, $now]) {
            SiteSetting::where('group', $group)->where('key', $key)->where('value', $was)
                ->update(['value' => $now]);
        }

        Cache::forget('site_settings');
    }
};
