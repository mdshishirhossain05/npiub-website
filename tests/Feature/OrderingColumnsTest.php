<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * Ordering columns are not named consistently and cannot easily be made so:
 * faculties, departments, people, programs and downloads order by `priority`,
 * while sliders, stats, pages, menu_items and features order by `sort_order`.
 * Nothing in the code says which is which, so writing the wrong one is a
 * mistake anybody makes once.
 *
 * SQLite accepts an unknown column in an ORDER BY without complaint, which is
 * why the suite stayed green while the university's MySQL threw a 500 and took
 * the Advisor & Deans page down. This is the guard for that, and it runs on
 * SQLite because it reads the schema rather than the database's tolerance.
 */
it('never orders a model by a column its table does not have', function () {
    $files = collect(File::allFiles(app_path()))
        ->filter(fn ($f) => $f->getExtension() === 'php');

    $offenders = [];

    foreach ($files as $file) {
        $source = (string) file_get_contents($file->getPathname());

        // Model::query()->orderBy('x')->orderBy('y') — the model is named in
        // the same expression, so there is no guessing about which table.
        preg_match_all(
            "/\b([A-Z][A-Za-z]+)::query\(\)((?:->[a-zA-Z]+\([^;]*?\))*?->orderBy\('([a-z_]+)'\))/",
            $source,
            $matches,
            PREG_SET_ORDER,
        );

        foreach ($matches as $match) {
            // The chain must belong to this query alone. Without this the match
            // ran on through an array literal from one query's ::query() to the
            // next query's ->orderBy(), and reported two faults that were not
            // there — a check that cries wolf is a check people switch off.
            if (str_contains($match[2], '::')) {
                continue;
            }

            $class = 'App\\Models\\'.$match[1];

            if (! class_exists($class)) {
                continue;
            }

            $table = (new $class)->getTable();

            if (! Schema::hasTable($table)) {
                continue;
            }

            // Every orderBy in that chain, not only the last.
            preg_match_all("/->orderBy\('([a-z_]+)'\)/", $match[2], $columns);

            foreach (array_unique($columns[1]) as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    $offenders[] = sprintf(
                        '%s: %s::query()->orderBy(\'%s\') — %s has no such column',
                        Str::after($file->getPathname(), base_path().'/'),
                        $match[1],
                        $column,
                        $table,
                    );
                }
            }
        }
    }

    expect(array_unique($offenders))->toBe([]);
});
