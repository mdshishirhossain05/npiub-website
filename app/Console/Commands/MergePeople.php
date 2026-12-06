<?php

namespace App\Console\Commands;

use App\Models\Person;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Join records that are one person entered once per department.
 *
 * Only that case. A person could hold exactly one department, so somebody
 * teaching in three was entered three times — and the directory showed the same
 * man three times over. One record can hold them all now.
 *
 * It will not touch the other two kinds of repeated name, and the distinction
 * matters more than the merge does:
 *
 *   Two posts of different kinds — a lecturer who is also Head of the ICT Cell,
 *   a trustee who is also an Adviser. A record carries one type and the type
 *   decides which list somebody appears in, so two posts need two records.
 *   Merging would take that person off one of the two lists.
 *
 *   Two posts of the same kind, or two people who share a name. Only somebody
 *   who knows them can say which, so this leaves them alone.
 *
 * The kept record gains every department the others were listed under. The
 * others are soft deleted, so nothing is destroyed and a mistake is reversible.
 */
class MergePeople extends Command
{
    protected $signature = 'npiub:merge-people
        {--apply : Merge them. Without this the command only reports.}';

    protected $description = 'Join records that are one person entered once per department. Reports first.';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $this->info($apply
            ? 'NPIUB MERGE — joining records that are one person entered once per department.'
            : 'NPIUB MERGE — report only. Nothing is changed. Re-run with --apply to merge.');
        $this->newLine();

        $groups = Person::query()
            ->get()
            ->groupBy(fn (Person $p) => mb_strtolower(trim((string) $p->name)))
            ->filter(fn ($g) => $g->count() > 1);

        $role = fn (Person $p) => mb_strtolower(trim((string) ($p->designation ?: $p->position)));

        // The one safe case: same type, same role, and they differ only by
        // which department they are in.
        $mergeable = $groups->filter(fn ($g) => $g->pluck('type')->unique()->count() === 1
            && $g->map($role)->unique()->count() === 1);

        if ($mergeable->isEmpty()) {
            $this->components->info('Nothing to merge. Any repeated names left are people holding two different posts, which need a record each.');

            return self::SUCCESS;
        }

        $rows = [];

        foreach ($mergeable as $people) {
            // The oldest record is the one with the history, the photograph and
            // the links pointing at it.
            $keep = $people->sortBy('id')->first();
            $drop = $people->reject(fn (Person $p) => $p->is($keep));

            $departments = $people->pluck('department_id')->filter()->unique()->values();

            $rows[] = [
                $keep->name,
                $keep->id.' (kept)',
                $drop->pluck('id')->implode(', '),
                $departments->count().' department(s)',
            ];

            if (! $apply) {
                continue;
            }

            DB::transaction(function () use ($keep, $drop, $departments) {
                $keep->departments()->syncWithoutDetaching($departments->all());

                foreach ($drop as $person) {
                    // Soft deleted: the row stays, so this is reversible and no
                    // photograph is destroyed.
                    $person->delete();
                }
            });
        }

        $this->table(
            ['Name', 'Keeping', $apply ? 'Deleted' : 'Would delete', 'Listed under'],
            $rows,
        );

        if ($apply) {
            Cache::flush();
            $this->newLine();
            $this->components->info('Merged. The deleted records are soft deleted — nothing is destroyed.');
            $this->line('  Check the pages, then run php artisan npiub:audit again.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->line('Nothing was changed. Run again with --apply to merge.');

        return self::SUCCESS;
    }
}
