<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where somebody stands on the administration page, as a fact about them.
 *
 * It was `priority`, the column the People table drags. Two things were wrong
 * with that, and the page showed both: the Director of the IQAC above the
 * Vice-Chancellor, and the Head of ICT above the Registrar.
 *
 * Dragging orders rows within one screen, and the administration is split
 * across two — University Leadership holds the Vice-Chancellor, the Treasurer
 * and the Registrar; Officers & Staff holds everybody else. No amount of
 * dragging in either can say which of the two a person outranks. The handle
 * existed and could not reach the thing it was meant to arrange.
 *
 * And the values in `priority` were only ever meaningful inside one office.
 * Read across all of them they were noise, which is what the page was sorting
 * by. The migration meant to replace them declined to, because it had been
 * told not to overwrite an order somebody had set — and could not tell that
 * order apart from the noise.
 *
 * A number on the person settles both. It travels with them whichever screen
 * they are edited on, it is the same field for everybody, and left blank it
 * means "work it out from the job title" (App\Support\OfficeRank), so it is
 * right before anybody has touched it and after somebody adds a person.
 *
 * Nullable on purpose. Blank is not zero: zero would be first on the page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->unsignedSmallInteger('rank_override')->nullable()->after('priority');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn('rank_override');
        });
    }
};
