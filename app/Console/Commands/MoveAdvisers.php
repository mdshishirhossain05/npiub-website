<?php

namespace App\Console\Commands;

use App\Models\Person;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Moves the university's advisers into the Advisers list.
 *
 * Until there was such a list, an adviser had to be filed as something they
 * are not. On this site five were filed as leadership and one as a faculty
 * member — so the sixth stood in the teaching directory among the lecturers,
 * and the other five, holding no office, fell into the catch-all at the foot
 * of the administration page under the heading "Other Officers".
 *
 * Doing it by hand is six trips through People → Move to another list. This is
 * the same thing in one command, and it reports before it writes.
 *
 * What it will not do is guess. It moves somebody only when their own post
 * says "Adviser" or "Advisor" — never on a name, never on a hunch — and it
 * never touches a trustee, because a trustee who also advises is a trustee on
 * the Board of Trustees page and moving them would take them off it.
 */
class MoveAdvisers extends Command
{
    protected $signature = 'npiub:move-advisers {--apply : Move them. Without this the command only reports.}';

    protected $description = 'Move people whose post is Adviser into the Advisers list. Reports first.';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $this->info($apply
            ? 'NPIUB ADVISERS — moving people whose post is Adviser into the Advisers list.'
            : 'NPIUB ADVISERS — report only. Nothing is moved. Re-run with --apply to move them.');
        $this->newLine();

        $candidates = Person::query()
            ->whereNot('type', Person::TYPE_ADVISER)
            // A trustee who also advises belongs on the Board of Trustees
            // page. Moving them would take them off it.
            ->whereNot('type', Person::TYPE_TRUSTEE)
            ->where(fn ($q) => $q
                ->where('position', 'like', 'Advis%r%')
                ->orWhere('designation', 'like', 'Advis%r%'))
            ->orderBy('name')
            ->get();

        if ($candidates->isEmpty()) {
            $this->components->info('Nobody to move — no post outside the Advisers list says "Adviser".');
            $this->reportTrustees();

            return self::SUCCESS;
        }

        $rows = $candidates->map(fn (Person $p) => [
            $p->name,
            $p->designation ?: $p->position,
            self::listName($p->type),
            $apply ? 'Advisers' : 'would move to Advisers',
        ])->all();

        $this->table(['Person', 'Post', 'In the list', $apply ? 'Moved to' : 'Would move to'], $rows);

        if (! $apply) {
            $this->newLine();
            $this->line('Nothing was moved. Run again with --apply to move them.');
            $this->reportTrustees();

            return self::SUCCESS;
        }

        foreach ($candidates as $person) {
            // Through the model, so the one-head-per-office rule and the menu
            // caches both see the change.
            $person->moveToList(Person::TYPE_ADVISER);
        }

        Cache::flush();

        $this->newLine();
        $this->line('Done. '.$candidates->count().' moved. They now appear under Advisers to the University');
        $this->line('on the administration page, and under People → Advisers in the admin panel.');
        $this->line('Any of them can be moved back with People → Move to another list.');

        $this->reportTrustees();

        return self::SUCCESS;
    }

    /**
     * Names the trustees whose post also says Adviser, without moving them.
     *
     * A quiet skip cannot be told from a missed record. If somebody sits on
     * the Board and advises as well, that is two posts and wants two records —
     * which is the university's call, not this command's.
     */
    private function reportTrustees(): void
    {
        $trustees = Person::query()
            ->where('type', Person::TYPE_TRUSTEE)
            ->where(fn ($q) => $q
                ->where('position', 'like', 'Advis%r%')
                ->orWhere('designation', 'like', 'Advis%r%'))
            ->pluck('name');

        if ($trustees->isEmpty()) {
            return;
        }

        $this->newLine();
        $this->components->info('Left alone, on the Board of Trustees: '.$trustees->implode(', ').'.');
        $this->line('Moving a trustee would take them off the Board of Trustees page. If they hold both');
        $this->line('posts, add a second record for the adviser post under People → Advisers.');
    }

    private static function listName(string $type): string
    {
        return match ($type) {
            Person::TYPE_FACULTY => 'Faculty Members',
            Person::TYPE_OFFICER => 'Officers & Staff',
            Person::TYPE_LEADERSHIP => 'Offices',
            Person::TYPE_TRUSTEE => 'Board of Trustees',
            default => $type,
        };
    }
}
