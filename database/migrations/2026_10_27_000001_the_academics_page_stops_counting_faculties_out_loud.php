<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Academics page opened with "…through three faculties and their academic
 * departments". True on the day it was written, and a sentence that goes
 * wrong by itself the moment a fourth faculty is added from the panel.
 *
 * It also described a page that no longer exists: that page was a grid of
 * department cards, and this one is the whole programme list with the degree,
 * the length and the credits on every line. The new sentence says so.
 *
 * Guarded on the exact text we shipped, so a university that has already
 * rewritten its own introduction keeps what it wrote.
 */
return new class extends Migration
{
    private const WAS = 'NPI University of Bangladesh delivers its programmes through three faculties and their academic departments.';

    private const NOW = 'The university teaches through its faculties and their departments. Every programme it offers is listed here, with the degree it leads to, its length and the credits it carries.';

    public function up(): void
    {
        DB::table('pages')->where('slug', 'academics')->where('excerpt', self::WAS)
            ->update(['excerpt' => self::NOW]);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'academics')->where('excerpt', self::NOW)
            ->update(['excerpt' => self::WAS]);
    }
};
