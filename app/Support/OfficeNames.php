<?php

namespace App\Support;

use Database\Seeders\PageSeeder;

/**
 * Three office pages were named after the person who runs them.
 *
 * On the administration page the offices are section headings and the people
 * are cards inside them, so "Director, IQAC" stood as a heading with
 * "Director, IQAC" printed again underneath as the holder's role — the same
 * words twice, which reads as a fault rather than as a hierarchy. Beside
 * "Office of the Vice-Chancellor" and "Office of the Registrar" it also made
 * the list look half-finished.
 *
 * Each page's own body text already used the office's proper name — "The
 * Office of the Controller of Examinations plans and conducts…", "The
 * Institutional Quality Assurance Cell (IQAC) works to…" — so the titles were
 * disagreeing with the pages they sat on.
 *
 * The slugs do not change, so no link and no bookmark breaks.
 *
 * @see PageSeeder for the pages themselves
 */
final class OfficeNames
{
    /**
     * slug => [the title that shipped, the office's own name, its excerpt].
     *
     * The rename matches the old title exactly, so a page the university has
     * renamed itself does not match and is left alone.
     *
     * @var array<string, array{was: string, now: string, excerpt?: string}>
     */
    public const RENAMED = [
        'office-controller' => [
            'was' => 'Controller of Examinations',
            'now' => 'Office of the Controller of Examinations',
        ],
        'iqac' => [
            'was' => 'Director, IQAC',
            'now' => 'Institutional Quality Assurance Cell (IQAC)',
            // The old excerpt was the cell's full name, which under the new
            // title would have printed the same words twice over.
            'excerpt' => 'Quality assurance, accreditation and continuous improvement.',
        ],
        'office-finance-accounts' => [
            'was' => 'Director, Finance & Accounts (F&A)',
            'now' => 'Finance & Accounts Office',
        ],
    ];
}
