<?php

use App\Support\OfficeNames;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Three office pages were named after the person who runs them.
 *
 * The administration page uses the office as a section heading and the people
 * as cards inside it, so "Director, IQAC" stood as a heading with "Director,
 * IQAC" printed again beneath it as the holder's role. Beside "Office of the
 * Vice-Chancellor" and "Office of the Registrar" the list read as half
 * finished — and each page's own body already used the office's proper name,
 * so the titles disagreed with the pages they sat on.
 *
 * Only a title that is still exactly what shipped is renamed. The slugs are
 * untouched, so no link, menu entry or bookmark changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (OfficeNames::RENAMED as $slug => $name) {
            $changes = ['title' => $name['now'], 'updated_at' => now()];

            if (isset($name['excerpt'])) {
                $changes['excerpt'] = $name['excerpt'];
            }

            DB::table('pages')->where('slug', $slug)->where('title', $name['was'])->update($changes);
        }
    }

    public function down(): void
    {
        foreach (OfficeNames::RENAMED as $slug => $name) {
            DB::table('pages')->where('slug', $slug)->where('title', $name['now'])
                ->update(['title' => $name['was'], 'updated_at' => now()]);
        }
    }
};
