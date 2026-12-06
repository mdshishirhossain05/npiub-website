<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Support\SectionPages;
use Database\Seeders\PageSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Puts the description back on a page whose content box has gone empty.
 *
 * Every one of the university's ten office pages was found empty on the live
 * site — the Vice-Chancellor's, the Registrar's, the Controller's, the
 * Library's, all of them — which is what they meant by saying the text about
 * each office used to be there and is not any more. Those pages were left
 * showing a holder's card and a staff grid and nothing to say what the office
 * is for.
 *
 * The text exists. PageSeeder holds a written description for each of them and
 * fills a page whose box is empty — but the seeder does not run on deploy, and
 * running it does more than this: it rewrites every page's title, excerpt,
 * menu position and published state from the file, so a page the university
 * has renamed loses the name, and a page they took down comes back up.
 *
 * This writes the content box and nothing else. Never over anything already
 * written — only where the box is empty, or still holds the auto-generated
 * "will be published soon" line — and it reports before it writes.
 */
class RestorePageText extends Command
{
    protected $signature = 'npiub:restore-page-text {--apply : Write the text. Without this the command only reports.}';

    protected $description = 'Put the description back on pages whose content box is empty. Reports first, and writes nothing else.';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $this->info($apply
            ? 'NPIUB PAGE TEXT — restoring the description on pages whose box is empty.'
            : 'NPIUB PAGE TEXT — report only. Nothing is written. Re-run with --apply to write.');
        $this->newLine();

        $rows = [];
        $skipped = 0;

        foreach (PageSeeder::pages() as $seed) {
            $slug = (string) $seed['slug'];
            $text = $seed['content'] ?? null;

            // Nothing written for this page in the first place — a section
            // heading, or a page whose own controller draws it.
            if (blank($text) || SectionPages::isHeading($slug)) {
                continue;
            }

            $page = Page::query()->where('slug', $slug)->first();

            if ($page === null) {
                continue;
            }

            $current = trim(strip_tags((string) $page->content));

            if ($current !== '' && ! str_contains($current, 'will be published soon')) {
                $skipped++;

                continue;
            }

            $rows[] = [
                $slug,
                Str::limit($page->title, 34),
                $current === '' ? 'empty' : 'placeholder',
                Str::limit(strip_tags($text), 46),
            ];

            if ($apply) {
                // Straight to the table, and one column only. Saving the model
                // would touch the rest of the row, and the point of this
                // command is that it does not.
                DB::table('pages')->where('id', $page->id)
                    ->update(['content' => $text, 'updated_at' => now()]);
            }
        }

        if ($rows === []) {
            $this->components->info('Nothing to restore — every page has its description.');
            $this->line('  Left alone: '.$skipped.' page(s) that already have text written on them.');

            return self::SUCCESS;
        }

        $this->table(['Slug', 'Title', 'Was', $apply ? 'Restored' : 'Would restore'], $rows);
        $this->newLine();
        $this->line('Left alone: '.$skipped.' page(s) that already have text written on them.');

        if (! $apply) {
            $this->newLine();
            $this->line('Nothing was written. Run again with --apply to restore these.');

            return self::SUCCESS;
        }

        Cache::flush();

        $this->newLine();
        $this->line('Done. '.count($rows).' page(s) restored. Only the content box was written —');
        $this->line('titles, excerpts, menu positions and published state were not touched.');
        $this->line('Every one of them can be edited in the admin panel under Pages.');

        return self::SUCCESS;
    }
}
